module.exports = {
  apps: [{
    name: 'zmc-website',
    script: './index.cjs',
    cwd: '/home/zmc/app',
    instances: 1,
    exec_mode: 'fork',
    env: {
      NODE_ENV: 'production',
      PORT: 3000,
      DATABASE_URL: process.env.DATABASE_URL || ''
    },
    error_file: '/home/zmc/app/logs/error.log',
    out_file: '/home/zmc/app/logs/out.log',
    log_file: '/home/zmc/app/logs/combined.log',
    time: true,
    max_memory_restart: '500M',
    restart_delay: 3000,
    watch: false
  }, {
    // Nightly crawl of zmc.org.zw + traininghub.zmc.org.zw -> data/chat-index.json
    // (run from a source checkout that has node_modules and Playwright's Chromium).
    name: 'zmc-crawler',
    script: 'npx',
    args: 'tsx script/crawl.ts',
    cwd: '/home/zmc/crawler',
    cron_restart: '0 2 * * *',
    autorestart: false,
    instances: 1,
    exec_mode: 'fork',
    max_memory_restart: '1G',
    env: {
      NODE_ENV: 'production',
      CHAT_INDEX_PATH: '/home/zmc/app/data/chat-index.json'
    }
  }]
};