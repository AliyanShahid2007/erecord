module.exports = {
  apps: [
    {
      name: 'erecord',
      script: 'php',
      args: '-S 0.0.0.0:3000 router.php',
      cwd: '/home/user/webapp',
      env: {
        NODE_ENV: 'development',
      },
      watch: false,
      instances: 1,
      exec_mode: 'fork',
      error_file: '/home/user/webapp/logs/error.log',
      out_file: '/home/user/webapp/logs/out.log',
    }
  ]
}
