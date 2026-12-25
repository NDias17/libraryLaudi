#!/usr/bin/env bash
# Amostras de recursos da VM/MySQL/contentores durante os testes de carga (#186).
# Uso: monitor.sh [intervalo_s] [duração_s] [ficheiro_csv]
set -u

interval="${1:-2}"
duration="${2:-120}"
out="${3:-/tmp/laudi-loadtest-monitor.csv}"
app_dir="/opt/laudi/app"
compose=(docker compose --env-file "$app_dir/.env.production" -f "$app_dir/compose.prod.yaml")

echo "timestamp,load1,mem_used_mb,mem_avail_mb,swap_used_mb,phpfpm_workers,phpfpm_rss_kb,app_cpu_pct,app_mem_mb,web_mem_mb,queue_cpu_pct,queue_mem_mb,ssr_cpu_pct,ssr_mem_mb,mysql_threads_connected,mysql_threads_running,mysql_questions,jobs,failed_jobs,disk_used_pct" > "$out"

end=$((SECONDS + duration))

while [ "$SECONDS" -lt "$end" ]; do
    ts=$(date -u +%FT%TZ)
    load1=$(awk '{print $1}' /proc/loadavg)
    read -r mem_used mem_avail <<< "$(free -m | awk '/^Mem:/{print $3, $7}')"
    swap_used=$(free -m | awk '/^Swap:/{print $3}')

    read -r fpm_workers fpm_rss <<< "$(ps -C php-fpm -o rss=,args= 2>/dev/null | awk '/pool www/{c++; s+=$1} END{print c+0, s+0}')"

    stats=$(cd "$app_dir" && "${compose[@]}" ps -q 2>/dev/null | xargs -r docker stats --no-stream --format '{{.Name}}|{{.CPUPerc}}|{{.MemUsage}}' 2>/dev/null)
    parse_stat() {
        local name="$1" field="$2"
        printf '%s\n' "$stats" | awk -F'|' -v n="$name" -v f="$field" '
            $1 ~ ("^laudi-prod-" n "-1$") {
                if (f == "cpu") { gsub(/%/, "", $2); print $2 }
                else { print $3 }
            }' | head -1
    }
    app_cpu=$(parse_stat app cpu); app_cpu=${app_cpu:-}
    app_mem=$(parse_stat app mem | awk '{print $1}'); app_mem=${app_mem:-}
    web_mem=$(parse_stat web mem | awk '{print $1}'); web_mem=${web_mem:-}
    queue_cpu=$(parse_stat queue cpu); queue_cpu=${queue_cpu:-}
    queue_mem=$(parse_stat queue mem | awk '{print $1}'); queue_mem=${queue_mem:-}
    ssr_cpu=$(parse_stat ssr cpu); ssr_cpu=${ssr_cpu:-}
    ssr_mem=$(parse_stat ssr mem | awk '{print $1}'); ssr_mem=${ssr_mem:-}

    read -r mysql_conn mysql_run mysql_questions <<< "$(/usr/local/bin/laudi-db -N -e "SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected','Threads_running','Questions');" 2>/dev/null | awk '
        $1 == "Threads_connected" { conn = $2 }
        $1 == "Threads_running" { run = $2 }
        $1 == "Questions" { q = $2 }
        END { print conn + 0, run + 0, q + 0 }')"
    jobs=$(/usr/local/bin/laudi-db -N -e "SELECT (SELECT COUNT(*) FROM jobs),(SELECT COUNT(*) FROM failed_jobs);" 2>/dev/null)
    read -r jobs_count failed_count <<< "$jobs"
    disk_pct=$(df --output=pcent / | tail -1 | tr -dc '0-9')

    echo "$ts,$load1,$mem_used,$mem_avail,$swap_used,${fpm_workers:-0},${fpm_rss:-0},$app_cpu,$app_mem,$web_mem,$queue_cpu,$queue_mem,$ssr_cpu,$ssr_mem,${mysql_conn:-},${mysql_run:-},${mysql_questions:-},${jobs_count:-},${failed_count:-},$disk_pct" >> "$out"
    sleep "$interval"
done
