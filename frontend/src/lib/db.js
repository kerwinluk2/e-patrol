import { openDB } from 'idb'

const DB_NAME = 'epatrol-db'
const DB_VERSION = 1

export async function initDB() {
  return openDB(DB_NAME, DB_VERSION, {
    upgrade(db) {
      // Pending operations queue
      if (!db.objectStoreNames.contains('pending_ops')) {
        const store = db.createObjectStore('pending_ops', { keyPath: 'id', autoIncrement: true })
        store.createIndex('type', 'type')
        store.createIndex('timestamp', 'timestamp')
      }

      // Cached patrol instances
      if (!db.objectStoreNames.contains('patrol_instances')) {
        db.createObjectStore('patrol_instances', { keyPath: 'id' })
      }

      // Cached routes
      if (!db.objectStoreNames.contains('routes')) {
        db.createObjectStore('routes', { keyPath: 'id' })
      }

      // Cached points
      if (!db.objectStoreNames.contains('patrol_points')) {
        db.createObjectStore('patrol_points', { keyPath: 'id' })
      }
    }
  })
}

export async function queueOfflineOperation(operation) {
  const db = await initDB()
  return db.add('pending_ops', {
    ...operation,
    timestamp: Date.now()
  })
}

export async function getPendingOperations() {
  const db = await initDB()
  return db.getAllFromIndex('pending_ops', 'timestamp')
}

export async function clearPendingOperation(id) {
  const db = await initDB()
  return db.delete('pending_ops', id)
}

export async function cachePatrolInstance(instance) {
  const db = await initDB()
  return db.put('patrol_instances', instance)
}

export async function getCachedPatrolInstance(id) {
  const db = await initDB()
  return db.get('patrol_instances', id)
}

export async function getCachedPatrolInstances() {
  const db = await initDB()
  return db.getAll('patrol_instances')
}

export async function cacheRoutes(routes) {
  const db = await initDB()
  const tx = db.transaction('routes', 'readwrite')
  await tx.objectStore('routes').clear()
  for (const route of routes) {
    await tx.objectStore('routes').put(route)
  }
  await tx.done
}

export async function getCachedRoutes() {
  const db = await initDB()
  return db.getAll('routes')
}