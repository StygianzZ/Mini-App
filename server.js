const WebSocket = require('ws');

// Parse command line arguments
const args = process.argv.slice(2).reduce((acc, arg) => {
  const [key, value] = arg.split('=');
  acc[key] = value;
  return acc;
}, {});

const port = args.port || 8101; // Default to 8101 now
const wss = new WebSocket.Server({ port });

// Store authenticated clients
const clients = new Map();

wss.on('connection', (ws) => {
  console.log('🔌 A client connected');
  let userId = null;
  
  ws.on('message', (message) => {
    try {
      const data = JSON.parse(message);
      console.log('📥 Received:', data);

      switch (data.type) {
        case 'auth':
          userId = data.data.userId;
          clients.set(userId, ws);
          ws.send(JSON.stringify({ type: 'auth', status: 'success' }));
          break;

        case 'ping':
          ws.send(JSON.stringify({ type: 'pong' }));
          break;

        case 'activity':
          if (!userId) {
            ws.send(JSON.stringify({ type: 'error', message: 'Not authenticated' }));
            return;
          }
          // Broadcast activity to all connected clients
          const { action, email } = data.data;
          const broadcastMessage = {
            type: 'activity',
            data: { action, email, timestamp: new Date().toISOString() }
          };
          clients.forEach((client) => {
            if (client.readyState === WebSocket.OPEN) {
              client.send(JSON.stringify(broadcastMessage));
            }
          });
          break;

        default:
          if (!userId) {
            ws.send(JSON.stringify({ type: 'error', message: 'Not authenticated' }));
            return;
          }
          console.warn('Unhandled message type:', data.type);
          break;
      }
    } catch (error) {
      console.error('Error processing message:', error);
      ws.send(JSON.stringify({ type: 'error', message: 'Invalid message format' }));
    }
  });

  ws.on('close', () => {
    if (userId) {
      clients.delete(userId);
    }
    console.log('❌ Client disconnected');
  });
});

console.log(`✅ WebSocket server is running at ws://localhost:${port}`);