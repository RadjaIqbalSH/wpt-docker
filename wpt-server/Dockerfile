FROM webdevops/php-apache:8.2
ENV WEB_DOCUMENT_ROOT=/opt/wptsrc/www

# Tools minimal + ffmpeg for server-side video rendering
RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip ca-certificates ffmpeg imagemagick && \
    rm -rf /var/lib/apt/lists/*

# Ambil source WPT server
RUN git clone --depth 1 https://github.com/catchpoint/WebPageTest.git /opt/wptsrc

# Salin semua *.ini.sample -> *.ini dan buat keys.ini kosong
RUN bash -lc 'shopt -s nullglob && for f in /opt/wptsrc/www/settings/*.ini.sample; do cp "$f" "${f%.sample}"; done' \
    && touch /opt/wptsrc/www/settings/keys.ini

# Izinkan URL non-FQDN (untuk test http://wpt-server/)
RUN sed -i 's/^allowNonFQDN=.*/allowNonFQDN=1/' /opt/wptsrc/www/settings/settings.ini
RUN sed -i 's/^;\?lighthouseThrottle=.*/lighthouseThrottle=1/' /opt/wptsrc/www/settings/settings.ini

# Patch: PHP 8 null-safe checks in Lighthouse blade to avoid count(null) fatals
RUN bash -lc 'set -e; f=/opt/wptsrc/www/resources/views/partials/lighthouse/details.blade.php; \
  sed -i \
    -e "s/@each('"'"'partials.lighthouse.requestchain'"'"', \\\$audit->details->chains, '"'"'chain'"'"')/@if(!empty(\\\$audit->details->chains))\\n@each('"'"'partials.lighthouse.requestchain'"'"', \\\$audit->details->chains, '"'"'chain'"'"')\\n@endif/" \
    -e "s/@if (count(\\\$audit->details->headings) &&/@if (!empty(\\\$audit->details->headings) \\\&\\\&/" \
    -e "s/@if (\\\$item->subItems \\\&\\\& count(\\\$item->subItems->items))/@if (!empty(\\\$item->subItems) \\\&\\\& !empty(\\\$item->subItems->items))/" \
    -e "s/@if (count(\\\$item->failures))/@if (!empty(\\\$item->failures))/" "$f"'

# Pakai locations.ini milik kita (hindari heredoc)
COPY --chown=application:application locations.ini /opt/wptsrc/www/settings/locations.ini

# Perbaiki permission untuk direktori hasil di container start
COPY entrypoint-10-fix-perms.sh /opt/docker/provision/entrypoint.d/10-fix-perms.sh
RUN chmod +x /opt/docker/provision/entrypoint.d/10-fix-perms.sh

# (No default override injected into lighthouse.php; we keep upstream file intact)

# Override Blade templates for Lighthouse to be PHP8-safe
COPY overrides/resources/views/partials/lighthouse/details.blade.php /opt/wptsrc/www/resources/views/partials/lighthouse/details.blade.php
COPY overrides/resources/views/components/lhdetail.blade.php /opt/wptsrc/www/resources/views/components/lhdetail.blade.php

# Override details.php to add robust waterfall fallback
COPY overrides/details.php /opt/wptsrc/www/details.php

# Patch: Lighthouse cell renderer null/objects safe default
RUN bash -lc 'set -e; f=/opt/wptsrc/www/resources/views/components/lhdetail.blade.php; \
  awk '\''{print} /@else/{flag=1} flag && /<td>/{print "        @php"; print "            if (is_object($item) || is_array($item)) {"; print "                echo e(json_encode($item));"; print "            } else {"; print "                echo e($item);"; print "            }"; print "        @endphp"; flag=0}'\'' "$f" > "$f.new" && mv "$f.new" "$f"'

# Opsi: longgarkan upload/post size (hasil WPT besar)
RUN bash -lc 'echo "upload_max_filesize=64M" >> /opt/docker/etc/php/php.ini && \
              echo "post_max_size=64M"      >> /opt/docker/etc/php/php.ini'

# Pastikan kepemilikan untuk runtime (user 'application' image ini)
RUN chown -R application:application /opt/wptsrc
