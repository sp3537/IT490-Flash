#!/bin/bash
PROD=100.105.94.75
FAILS=0
while true; do
  if curl -skf --max-time 5 -o /dev/null https://$PROD/login.php; then
    FAILS=0
    if systemctl is-active --quiet apache2; then
      systemctl stop apache2
      echo "Prod is back, standby stepping down"
    fi
  else
    FAILS=$((FAILS+1))
    echo "Prod check failed ($FAILS)"
    if [ $FAILS -ge 3 ] && ! systemctl is-active --quiet apache2; then
      systemctl start apache2
      echo "Prod is down, standby taking over"
    fi
  fi
  sleep 10
done
