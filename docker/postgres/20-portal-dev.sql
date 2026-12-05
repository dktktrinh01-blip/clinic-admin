-- Chỉ DEV/TEST (VM 220): DB GIẢ `nhakhoa_portal_dev` mô phỏng schema `portal` của DB nha khoa (clinic-manager ADR-057).
-- Cột view portal.lich_hen GIỐNG prod: gio_bat_dau, gio_ket_thuc (timestamptz), ma_bn, ten_bn (đã che), loai_hen, bac_si, trang_thai.
-- Dữ liệu 100% GIẢ; ngày tính theo "hôm nay" mỗi lần đọc → không cũ đi. Chạy lại được (idempotent).
-- Volume cũ: docker compose exec postgres psql -U clinic_admin -d postgres -f /docker-entrypoint-initdb.d/20-portal-dev.sql

SELECT 'CREATE DATABASE nhakhoa_portal_dev' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'nhakhoa_portal_dev')\gexec

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'clinic_admin_ro') THEN
        CREATE ROLE clinic_admin_ro LOGIN PASSWORD 'dev-only-ro';   -- mật khẩu GIẢ, chỉ dev (prod: phiên hạ tầng đặt ở B6)
    END IF;
END $$;
ALTER ROLE clinic_admin_ro SET default_transaction_read_only = on;

\connect nhakhoa_portal_dev

CREATE SCHEMA IF NOT EXISTS gia;      -- bảng nguồn giả (prod: public.appointments …), role ro KHÔNG được đọc
CREATE SCHEMA IF NOT EXISTS portal;

CREATE TABLE IF NOT EXISTS gia.lich_hen_mau (
    id          serial PRIMARY KEY,
    lech_ngay   int  NOT NULL,          -- so với hôm nay (giờ VN)
    gio         time NOT NULL,
    phut        int  NOT NULL DEFAULT 30,
    ma_bn       varchar(8),
    ten_bn      text,                   -- đã che sẵn (prod: portal.che_ten)
    loai_hen    varchar(100),
    bac_si      varchar(255),
    trang_thai  varchar(100)
);

INSERT INTO gia.lich_hen_mau (lech_ngay, gio, phut, ma_bn, ten_bn, loai_hen, bac_si, trang_thai)
SELECT * FROM (VALUES
    (0,  time '08:00', 30, 'BN000001', 'N. Văn An',      'Khám tổng quát', 'BS. Giả A', 'Đã đặt'),
    (0,  time '09:30', 60, 'BN000002', 'T. Thị Bình',    'Lấy cao răng',   'BS. Giả B', 'Đã đến'),
    (0,  time '14:00', 45, 'BN000003', 'L. Hoàng Cường', 'Trám răng',      'BS. Giả A', 'Đã đặt'),
    (0,  time '17:00', 30, NULL,       NULL,             'Họp nội bộ',     'BS. Giả A', 'Đã đặt'),
    (1,  time '08:30', 30, 'BN000004', 'P. Thu Dung',    'Tái khám',       'BS. Giả B', 'Đã đặt'),
    (1,  time '10:00', 90, 'BN000005', 'V. Minh Em',     'Nhổ răng khôn',  'BS. Giả A', 'Đã đặt'),
    (-1, time '15:00', 30, 'BN000006', 'Đ. Thị Giang',   'Khám tổng quát', 'BS. Giả B', 'Hoàn tất'),
    (-40, time '09:00', 30, 'BN000007', 'H. Văn Hải',    'Khám tổng quát', 'BS. Giả A', 'Hoàn tất')   -- quá 30 ngày → view loại
) AS v(lech_ngay, gio, phut, ma_bn, ten_bn, loai_hen, bac_si, trang_thai)
WHERE NOT EXISTS (SELECT 1 FROM gia.lich_hen_mau);

CREATE OR REPLACE VIEW portal.lich_hen AS
SELECT
    (((now() AT TIME ZONE 'Asia/Ho_Chi_Minh')::date + m.lech_ngay + m.gio) AT TIME ZONE 'Asia/Ho_Chi_Minh')                                   AS gio_bat_dau,
    (((now() AT TIME ZONE 'Asia/Ho_Chi_Minh')::date + m.lech_ngay + m.gio) AT TIME ZONE 'Asia/Ho_Chi_Minh') + make_interval(mins => m.phut) AS gio_ket_thuc,
    m.ma_bn,
    m.ten_bn,
    m.loai_hen,
    m.bac_si,
    m.trang_thai
FROM gia.lich_hen_mau m
WHERE m.lech_ngay >= -30;

REVOKE ALL ON SCHEMA gia FROM PUBLIC;
REVOKE ALL ON SCHEMA portal FROM PUBLIC;
REVOKE ALL ON ALL TABLES IN SCHEMA portal FROM PUBLIC;
GRANT CONNECT ON DATABASE nhakhoa_portal_dev TO clinic_admin_ro;
GRANT USAGE ON SCHEMA portal TO clinic_admin_ro;
GRANT SELECT ON ALL TABLES IN SCHEMA portal TO clinic_admin_ro;
