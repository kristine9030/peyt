// Lets the app show notifications on phones, and opens the calendar when one is tapped.
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(clients.openWindow('index.php?p=misses'));
});
