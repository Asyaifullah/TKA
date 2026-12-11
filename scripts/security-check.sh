#!/usr/bin/env bash
# =====================================================================
#  SITLAKEB TKA - pemeriksaan keamanan cepat dari luar (black-box)
#
#  Pakai:  bash scripts/security-check.sh https://alamat-aplikasi/
#
#  Aman dijalankan ke server produksi: hanya membaca (GET/HEAD),
#  tidak login, tidak mengirim data. Jalankan setiap kali selesai deploy.
#  Hasil: PASS / FAIL per item, exit code 1 bila ada yang FAIL.
# =====================================================================
set -uo pipefail

BASE="${1:?Contoh: bash scripts/security-check.sh https://sitlakeb.example.go.id/}"
BASE="${BASE%/}"
FAIL=0

pass() { printf '  \033[32mPASS\033[0m  %s\n' "$1"; }
fail() { printf '  \033[31mFAIL\033[0m  %s\n' "$1"; FAIL=1; }

status() { curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$1"; }
headers() { curl -s -D - -o /dev/null --max-time 15 "$1"; }

echo "== 1. File & folder rahasia harus TIDAK bisa diakses"
for p in .env .env.example .git/HEAD .git/config composer.json composer.lock \
         database.sql readme.md isrgrootx1.pem vercel.json \
         application/config/database.php application/logs/ system/core/CodeIgniter.php \
         vendor/autoload.php database/ docs/MANUAL_BOOK.md scripts/backup.sh \
         uploads/ uploads/index.html; do
    c=$(status "$BASE/$p")
    if [ "$c" = "200" ]; then fail "/$p terbuka ($c)"
    elif [ "$c" = "000" ]; then fail "/$p tidak ada respons (cek koneksi)"
    else pass "/$p ditolak ($c)"; fi
done

echo "== 2. Halaman internal wajib login (harus redirect / ditolak)"
for p in dashboard admin approval operator user files/serve uploads/1/x.pdf berkas/1/x.pdf cron/run; do
    c=$(status "$BASE/$p")
    if [ "$c" = "200" ]; then fail "/$p bisa dibuka tanpa login"
    elif [ "$c" = "000" ]; then fail "/$p tidak ada respons (cek koneksi)"
    else pass "/$p terlindungi ($c)"; fi
done

echo "== 3. Header keamanan"
H=$(headers "$BASE/login")
for h in 'X-Content-Type-Options: nosniff' 'X-Frame-Options' 'Referrer-Policy' \
         'Content-Security-Policy' 'Permissions-Policy'; do
    if grep -qi "^$h" <<< "$H"; then pass "$h"; else fail "header $h tidak ada"; fi
done
if grep -qi '^X-Powered-By' <<< "$H"; then fail "X-Powered-By membocorkan versi PHP"; else pass "X-Powered-By disembunyikan"; fi
if grep -qiE '^Server: .*[0-9]' <<< "$H"; then fail "header Server menampilkan versi: $(grep -i '^Server:' <<< "$H" | tr -d '\r')"; else pass "header Server tanpa nomor versi"; fi

echo "== 4. Cookie sesi"
C=$(grep -i '^Set-Cookie: ci_session' <<< "$H" | head -n1)
if [ -z "$C" ]; then fail "cookie ci_session tidak ditemukan"; else
    grep -qi 'httponly' <<< "$C" && pass "cookie HttpOnly" || fail "cookie tanpa HttpOnly"
    grep -qi 'samesite' <<< "$C" && pass "cookie SameSite" || fail "cookie tanpa SameSite"
    if [[ "$BASE" == https://* ]]; then
        grep -qi 'secure' <<< "$C" && pass "cookie Secure" || fail "cookie tanpa Secure"
    fi
fi

echo "== 5. HTTPS"
if [[ "$BASE" == https://* ]]; then
    grep -qi '^Strict-Transport-Security' <<< "$H" && pass "HSTS aktif" || fail "HSTS tidak ada"
    HTTP_URL="http://${BASE#https://}"
    R=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 15 "$HTTP_URL/login")
    [[ "$R" == 30[18]\ https://* ]] && pass "HTTP dialihkan ke HTTPS" || fail "HTTP tidak dialihkan ke HTTPS ($R)"
else
    echo "  SKIP  alamat bukan https:// (cek HTTPS dilewati)"
fi

echo "== 6. Mode debug mati (error tidak membocorkan path/SQL)"
B=$(curl -s --max-time 15 "$BASE/halaman-tidak-ada-$RANDOM")
if grep -qiE 'Stack trace|Filename:|Line Number:|A PHP Error|Database Error|Fatal error' <<< "$B"; then
    fail "halaman error menampilkan detail teknis"
else pass "halaman error tidak membocorkan detail"; fi

echo "== 7. Health check"
c=$(status "$BASE/health")
[ "$c" = "200" ] && pass "/health = 200" || fail "/health = $c"

echo
if [ "$FAIL" = 0 ]; then echo "Semua pemeriksaan LULUS."; else echo "Ada pemeriksaan GAGAL, lihat FAIL di atas."; fi
exit "$FAIL"
