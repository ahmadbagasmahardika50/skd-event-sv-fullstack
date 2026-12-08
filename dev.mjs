import { spawn } from 'node:child_process'
import { resolve } from 'node:path'

const rootDir = import.meta.dirname
const backendDir = resolve(rootDir, 'backend')
const frontendDir = resolve(rootDir, 'frontend')

const processes = []

function startProcess(name, command, args, cwd) {
  const child = spawn(command, args, {
    cwd,
    stdio: 'inherit',
    shell: process.platform === 'win32',
  })

  child.on('exit', (code) => {
    if (code !== null && code !== 0) {
      console.error(`[${name}] exited with code ${code}`)
    }
  })

  processes.push(child)
  return child
}

console.log('Menjalankan SV Event Fullstack...')
console.log('- Backend API : http://127.0.0.1:8000')
console.log('- Frontend Web: http://localhost:5173')

startProcess('backend', 'php', ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'], backendDir)
startProcess('frontend', 'npm', ['run', 'dev'], frontendDir)

function shutdown() {
  for (const proc of processes) {
    if (!proc.killed) {
      proc.kill('SIGTERM')
    }
  }
  process.exit(0)
}

process.on('SIGINT', shutdown)
process.on('SIGTERM', shutdown)
