#!/usr/bin/env bash
# Deploy clinic-admin trên VM 200 (máy app nha khoa) – ADR-002 clinic-admin, khuôn infra/conventions/template/deploy.sh.
# Chạy trong /opt/clinic-admin (bản clone git, kéo bằng user Forgejo deploy-* – chỉ đọc), dưới user bsdadmin:
#   ./deploy.sh vYYYY.MM.DD-N     (runner clinic-prod: sudo -n -u bsdadmin /opt/clinic-admin/deploy.sh "<tag>"; hoặc phiên hạ tầng chạy tay)
# - Chỉ nhận tag nằm trên origin/main.
# - Postgres DÙNG CHUNG (alias clinic-db-postgres trên mạng ngoài `clinic-db`, internal) – không có postgres trong stack.
# - Dump DB clinic_admin TRƯỚC deploy → /opt/backups/clinic-admin/ (giữ 10 bản; Synology kéo /opt/backups hằng đêm).
# - Entrypoint image prod tự chạy migrate --force + optimize khi khởi động; Funnel do service `tailscale` lo.
# Lùi bản: ./deploy.sh <tag-truoc>  (migration không tự lùi – dữ liệu: pg_restore bản dump pre-<tag>-*.dump, xem runbook).
main() {
  set -Eeuo pipefail
  local tag="${1:?Dùng: ./deploy.sh vYYYY.MM.DD-N}"
  local dir log dc backup_dir net pg_image pw db_user db_name
  dir="$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")" && pwd)"
  log="$HOME/deploy-clinic-admin.log"
  backup_dir="${BACKUP_DIR:-/opt/backups/clinic-admin}"
  net=clinic-db
  pg_image=postgres:17-alpine          # cùng bản Postgres chung của VM 200 (pg_dump khớp phiên bản)
  cd "$dir"
  exec 9>/tmp/deploy-clinic-admin.lock
  flock -n 9 || { echo "[$(date '+%F %T')] Đang có deploy clinic-admin khác – dừng"; exit 1; }
  exec > >(tee -a "$log") 2>&1
  say() { printf '\n[%s] %s\n' "$(date '+%F %T')" "$*"; }
  dc=(docker compose -p clinic-admin -f compose.yml -f compose.prod.yml --env-file .env.prod)
  # Đọc 1 biến từ .env.prod (không source cả file, không in ra)
  envval() { sed -n "s/^$1=//p" .env.prod | tail -n1 | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'\$/\1/"; }

  [[ "$tag" =~ ^v[0-9]{4}\.[0-9]{2}\.[0-9]{2}-[0-9]+$ ]] || { say "Tag sai dạng: $tag"; exit 1; }
  [[ -f .env.prod ]] || { say "Thiếu .env.prod"; exit 1; }

  say "Deploy $tag (đang chạy: $(git describe --tags --always 2>/dev/null))"
  git fetch --quiet --tags --prune origin
  git rev-parse -q --verify "refs/tags/$tag" >/dev/null || { say "Không có tag $tag trên Forgejo"; exit 1; }
  if ! git merge-base --is-ancestor "$tag" origin/main; then
    say "DỪNG: tag $tag KHÔNG nằm trên origin/main"; exit 1
  fi

  # Mạng tới Postgres chung (internal). Phiên hạ tầng gắn Postgres vào với alias clinic-db-postgres (B6).
  docker network inspect "$net" >/dev/null 2>&1 || { say "Tạo network $net (internal)"; docker network create --internal "$net" >/dev/null; }

  db_user="$(envval DB_USERNAME)"; db_user="${db_user:-clinic_admin}"
  db_name="$(envval DB_DATABASE)"; db_name="${db_name:-clinic_admin}"
  pw="$(envval DB_PASSWORD)"
  [[ -n "$pw" ]] || { say "Thiếu DB_PASSWORD trong .env.prod"; exit 1; }
  if ! docker run --rm --network "$net" "$pg_image" pg_isready -q -h clinic-db-postgres -U "$db_user" -d "$db_name"; then
    say "DỪNG: không tới được clinic-db-postgres trên mạng $net – Postgres chung chưa gắn mạng/alias? (runbook B6)"; exit 1
  fi

  # Bản lùi dữ liệu: dump DB clinic_admin trước khi đổi code / migrate – giữ 10 bản gần nhất
  mkdir -p "$backup_dir"
  local dump="$backup_dir/pre-${tag}-$(date +%Y%m%d-%H%M%S).dump"
  say "pg_dump $db_name → $dump"
  PGPASSWORD="$pw" docker run --rm -e PGPASSWORD --network "$net" "$pg_image" \
    pg_dump -h clinic-db-postgres -U "$db_user" -Fc "$db_name" > "$dump.part"
  mv "$dump.part" "$dump"
  chmod 600 "$dump"
  ls -1t "$backup_dir"/pre-*.dump | tail -n +11 | xargs -r rm -f
  unset pw

  git -c advice.detachedHead=false checkout --quiet "$tag"
  git rev-parse HEAD > REVISION

  say "Build image prod"
  "${dc[@]}" build --pull app
  say "Bật stack (entrypoint: migrate --force + optimize; tailscale Funnel)"
  "${dc[@]}" up -d --wait --remove-orphans

  say "Kiểm /up trong container app"
  for _ in $(seq 1 30); do
    if "${dc[@]}" exec -T app curl -fsS -o /dev/null http://localhost:8080/up; then
      say "OK: $tag ($(cut -c1-7 REVISION)) đang chạy – https://clinic-admin.tail57f8f9.ts.net"
      "${dc[@]}" ps --format '{{.Service}}: {{.State}}' || true
      exit 0
    fi
    sleep 2
  done
  say "LỖI: /up không trả 200 – xem '${dc[*]} logs app'; lùi: ./deploy.sh <tag-truoc>"; exit 2
}
main "$@"; exit
