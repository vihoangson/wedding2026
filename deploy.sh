git add .
git commit -m "commit_message"
git pull
git push
ssh sondev@206.189.92.105 "cd /var/docker/wedding/src && git fetch && git checkout laravel_template && git pull "
ssh sondev@206.189.92.105 "cd /var/docker/wedding/ && docker compose down && (docker network inspect shared_net >/dev/null 2>&1 || docker network create shared_net) && docker compose up -d"
