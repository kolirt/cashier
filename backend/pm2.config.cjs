module.exports = {
  apps: [
    {
      name: 'cashier-new-octane',
      script: 'artisan',
      exec_mode: 'fork',
      interpreter: 'php',
      interpreter_args: '-d variables_order=EGPCS',
      instances: 1,
      merge_logs: true,
      log_type: 'raw',
      cwd: './',
      args: 'octane:start --host=127.0.0.1 --port=8000 --workers=16 --max-requests=10000',

      autorestart: true,
      watch: false,
      max_memory_restart: '250M',

      env: {
        NODE_ENV: 'production'
      }
    },
    {
      name: 'cashier-new-horizon',
      script: 'artisan',
      exec_mode: 'fork',
      interpreter: 'php',
      instances: 1,
      merge_logs: true,
      log_type: 'raw',
      cwd: './',
      args: 'horizon',

      autorestart: true,
      watch: false,
      max_memory_restart: '250M',

      env: {
        NODE_ENV: 'production'
      }
    },
    {
      name: 'cashier-new-reverb',
      script: 'artisan',
      exec_mode: 'fork',
      interpreter: 'php',
      instances: 1,
      merge_logs: true,
      log_type: 'raw',
      cwd: './',
      args: 'reverb:start --host=0.0.0.0 --port=8080',

      autorestart: true,
      watch: false,
      max_memory_restart: '250M',

      env: {
        NODE_ENV: 'production'
      }
    }
  ]
}
