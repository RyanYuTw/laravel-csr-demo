#!/usr/bin/env bash
# 首次啟動 docker-compose 後，手動執行一次此腳本以建立 Primary → Replica 複寫關係（示範 HA 架構用）。
set -euo pipefail

docker compose exec mysql-replica mysql -uroot -proot_password -e "
  STOP SLAVE;
  CHANGE MASTER TO
    MASTER_HOST='mysql-primary',
    MASTER_USER='repl',
    MASTER_PASSWORD='repl_password',
    MASTER_AUTO_POSITION=1;
  START SLAVE;
"

docker compose exec mysql-replica mysql -uroot -proot_password -e "SHOW SLAVE STATUS\G" | grep -E "Slave_IO_Running|Slave_SQL_Running"
