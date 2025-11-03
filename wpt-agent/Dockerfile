FROM python:3.11-slim

ARG DEBIAN_FRONTEND=noninteractive
ARG WPTAGENT_REF=master   # tidak dipakai jika branch tidak ada

# OS deps untuk agent + browser + Xvfb + video
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates gnupg2 curl wget unzip git xauth sudo psmisc \
    ffmpeg xvfb x11-utils iproute2 traceroute imagemagick \
    fonts-liberation fonts-dejavu ttf-bitstream-vera \
    jq procps tzdata udev \
 && rm -rf /var/lib/apt/lists/*

# ---- Google Chrome + Firefox (hindari 'Signed-By conflict') ----
RUN install -d -m 0755 /etc/apt/keyrings && \
    curl -fsSL https://dl.google.com/linux/linux_signing_key.pub | gpg --dearmor -o /etc/apt/keyrings/google-linux-signing-keyring.gpg && \
    bash -lc 'printf "repo_add_once=false\nrepo_reenable_on_distupgrade=false\n" > /etc/default/google-chrome' && \
    echo "deb [arch=amd64 signed-by=/etc/apt/keyrings/google-linux-signing-keyring.gpg] http://dl.google.com/linux/chrome/deb/ stable main" > /etc/apt/sources.list.d/google-chrome.list && \
    apt-get update && apt-get install -y --no-install-recommends \
      google-chrome-stable firefox-esr && \
    rm -rf /var/lib/apt/lists/*

# ---- Node + Lighthouse ----
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
  && apt-get install -y --no-install-recommends nodejs \
  && npm i -g lighthouse@12

# ---- WPT Agent ----
WORKDIR /opt
# Clone tanpa pin branch agar selalu pakai default terbaru
RUN git clone --depth 1 https://github.com/WPO-Foundation/wptagent.git
WORKDIR /opt/wptagent

# python:3.11-slim TIDAK kena PEP 668 → pip install mulus
# Install python modules mirroring ubuntu_install.sh (tanpa sudo/interaktif)
RUN pip install --no-cache-dir \
    dnspython monotonic pillow psutil requests tornado wsaccel brotli \
    fonttools selenium future usbmuxwrapper pytz tzlocal xvfbwrapper

# Jalankan agent (xvfb + dockerized + shaper none)
CMD ["bash", "-lc", "xvfb-run -a python wptagent.py -vvvv --dockerized --server \"${WPT_SERVER:-http://wpt-server/work/}\" --location \"${WPT_LOCATION:-Docker-Local}\" --key \"${WPT_KEY:-secret123}\" --xvfb 1 --shaper ${WPT_SHAPER:-none} --exit 120"]
