import os
import subprocess
import time
from urllib.request import urlopen


def launch_chrome_for_login():
    base_dir = os.path.dirname(os.path.abspath(__file__))
    profile_dir = os.path.join(base_dir, "shopee_profile")
    os.makedirs(profile_dir, exist_ok=True)

    cmd = [
        "/usr/bin/google-chrome",
        "--remote-debugging-port=9222",
        f"--user-data-dir={profile_dir}",
        "--disable-dev-shm-usage",
        "https://shopee.co.id/buyer/login",
    ]

    subprocess.Popen(
        cmd,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
        start_new_session=True,
    )

    for _ in range(10):
        try:
            with urlopen("http://127.0.0.1:9222/json/version", timeout=1) as resp:
                if resp.status == 200:
                    print("[LOGIN] Chrome aktif di http://127.0.0.1:9222")
                    return
        except Exception:
            time.sleep(0.5)

    print("[LOGIN] Cek jendela Chrome yang terbuka.")


if __name__ == "__main__":
    launch_chrome_for_login()