import os
import re
import sys
import json
import time
import queue
import socket
import threading
import subprocess
from datetime import datetime

import pika

RABBITMQ_HOST = os.environ.get("RABBITMQ_HOST", "localhost")
RABBITMQ_USER = os.environ.get("RABBITMQ_USER", "listener")
RABBITMQ_PASSWORD = os.environ.get("RABBITMQ_PASSWORD", "CHANGE_ME")
RABBITMQ_VHOST = os.environ.get("RABBITMQ_VHOST", "shlok")
EXCHANGE = "logExchange"
HOST = socket.gethostname()

lines = queue.Queue(maxsize=5000)

ERROR_WORDS = re.compile(r"error|traceback|exception|fatal|failed|refused|denied", re.I)
WARNING_WORDS = re.compile(r"warn|retrying|lost connection|false", re.I)


def level_for(text):
    if ERROR_WORDS.search(text):
        return "error"
    if WARNING_WORDS.search(text):
        return "warning"
    return "info"


def follow(name, command):
    while True:
        try:
            proc = subprocess.Popen(command, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)
            for raw in proc.stdout:
                text = raw.strip()
                if not text:
                    continue
                entry = {
                    "time": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                    "host": HOST,
                    "source": name,
                    "level": level_for(text),
                    "message": text[:2000],
                }
                try:
                    lines.put_nowait(entry)
                except queue.Full:
                    pass
            proc.wait()
        except Exception as error:
            print(f"{name}: {error}", flush=True)
        time.sleep(5)


def parse_sources(args):
    sources = []
    for arg in args:
        name, _, target = arg.partition("=")
        if not target:
            target, name = name, os.path.basename(name)
        if target.startswith("unit:"):
            command = ["journalctl", "-f", "-n", "0", "-o", "cat", "-u", target[5:]]
        else:
            command = ["tail", "-n", "0", "-F", target]
        sources.append((name, command))
    return sources


def publish_forever():
    credentials = pika.PlainCredentials(RABBITMQ_USER, RABBITMQ_PASSWORD)
    params = pika.ConnectionParameters(
        host=RABBITMQ_HOST, virtual_host=RABBITMQ_VHOST,
        credentials=credentials, heartbeat=60
    )
    pending = None
    while True:
        try:
            connection = pika.BlockingConnection(params)
            channel = connection.channel()
            channel.exchange_declare(EXCHANGE, "topic", durable=True)
            print(f"Log shipper on {HOST} connected to {RABBITMQ_HOST}", flush=True)
            while True:
                if pending is None:
                    try:
                        pending = lines.get(timeout=1)
                    except queue.Empty:
                        connection.process_data_events(0)
                        continue
                channel.basic_publish(
                    exchange=EXCHANGE,
                    routing_key=f"log.{HOST}.{pending['level']}",
                    body=json.dumps(pending),
                    properties=pika.BasicProperties(delivery_mode=2, content_type="application/json"),
                )
                pending = None
        except KeyboardInterrupt:
            return
        except pika.exceptions.AMQPError as error:
            print(f"Lost connection to RabbitMQ ({error.__class__.__name__}), retrying in 5 seconds", flush=True)
            time.sleep(5)


def main():
    sources = parse_sources(sys.argv[1:])
    if not sources:
        raise SystemExit("usage: log_shipper.py name=/path/to/file name=unit:service ...")
    for name, command in sources:
        threading.Thread(target=follow, args=(name, command), daemon=True).start()
        print(f"Watching {name}: {' '.join(command)}", flush=True)
    publish_forever()


if __name__ == "__main__":
    main()
