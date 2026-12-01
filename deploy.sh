#!/usr/bin/env bash
# Deploy clinic-admin trên VM 230 (khuôn infra/conventions/template/deploy.sh + Tools Hub).
# Chạy trong /srv/clinic-admin (bản clone git, kéo bằng user Forgejo deploy-* – chỉ đọc):
#   ./deploy.sh vYYYY.MM.DD-N        (runner apps-prod gọi khi có tag v*; hoặc phiên hạ tầng chạy tay)
# Chỉ nhận tag nằm trên origin/main. Entrypoint image prod tự chạy migrate --force + optimize khi khởi động.
# Network ngoài `apps-api` (n8n gọi http://clinic-admin-app:8080/api/data/v1/...) – tạo nếu thiếu.
# Lùi bản: ./deploy.sh <tag-truoc>  (migration không tự lùi – dữ liệu trước deploy: backups/pre-<tag>-*.dump, pg_restore).
main() {
  set -Eeuo pipefail
  local tag="${1:?Dùng: ./deploy.sh vYYYY.MM.DD-N}"
  local dir log up_url dc
  dir="$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")" && pwd)"
  log="$HOME/deploy-clinic-admin.log"
  up_url="${UP_URL:-http://127.0.0.1:8082/up}"
  cd "$dir"
  exec 9>/tmp/deploy-clinic-admin.lock
  flock -n 9 || { echo "[$(date '+%F %T')] Đang có deploy clinic-admin khác – dừng"; exit 1; }
  exec > >(tee -a "$log") 2>&1
  say() { printf '\n[%s] %s\n' "$(date '+%F %T')" "$*"; }
  dc=(docker compose -p clinic-admin -f compose.yml -f compose.prod.yml --env-file .env.prod)

  [[ "$tag" =~ ^v[0-9]{4}\.[0-9]{2}\.[0-9]{2}-[0-9]+$ ]] || { say "Tag sai dạng: $tag"; exit 1; }
  [[ -f .env.prod ]] || { say "Thiếu .env.prod"; exit 1; }

  say "Deploy $tag (đang chạy: $(git describe --tags --always 2>/dev/null))"
  git fetch --quiet --tags --prune origin
  git rev-parse -q --verify "refs/tags/$tag" >/dev/null || { say "Không có tag $tag trên Forgejo"; exit 1; }
  if ! git merge-base --is-ancestor "$tag" origin/main; then
    say "DỪNG: tag $tag KHÔNG nằm trên origin/main"; exit 1
  fi
  # Bản lùi dữ liệu: dump DB đang chạy trước khi đổi code / migrate – giữ 5 bản gần nhất trong backups/
  if [[ -n "$("${dc[@]}" ps -q --status running postgres 2>/dev/null)" ]]; then
    mkdir -p backups
    local dump="backups/pre-${tag}-$(date +%Y%m%d-%H%M%S).dump"
    say "pg_dump → $dump"
    "${dc[@]}" exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > "$dump"
    ls -1t backups/pre-*.dump | tail -n +6 | xargs -r rm -f
  fi
  git -c advice.detachedHead=false checkout --quiet "$tag"
  git rev-parse HEAD > REVISION

  docker network inspect apps-api >/dev/null 2>&1 || { say "Tạo network apps-api"; docker network create apps-api >/dev/null; }

  say "Build image prod"
  "${dc[@]}" build --pull app
  say "Bật stack (entrypoint: migrate --force + optimize)"
  "${dc[@]}" up -d --wait --remove-orphans

  say "Kiểm $up_url"
  for _ in $(seq 1 30); do
    curl -fsS -o /dev/null "$up_url" && { say "OK: $tag ($(cut -c1-7 REVISION)) đang chạy – https://apps-prod.tail57f8f9.ts.net:8447"; exit 0; }
    sleep 2
  done
  say "LỖI: $up_url không trả 200 – xem 'docker compose -p clinic-admin logs app'; lùi: ./deploy.sh <tag-truoc>"; exit 2
}
main "$@"; exit
