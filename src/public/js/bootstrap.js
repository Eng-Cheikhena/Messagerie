import _ from "lodash";
window._ = _;

import axios from "axios";
window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

let token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common["X-CSRF-TOKEN"] = token.content;
} else {
    console.error("CSRF token not found");
}

import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: "pusher",
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: true,
    enabledTransports: ["ws", "wss"],
});

// Listen for the NewMessageEvent
// Assuming `conversationId` is available globally or passed in a similar way as in your Blade file.
// For demonstration, we'll use a placeholder. In a real application, you'd get this dynamically.
 // Replace with the actual conversation ID when applicable



// If you want to listen to a public channel without a specific conversation ID
// This is just an example, your NewMessageEvent is tied to a conversation ID.
/*
window.Echo.channel('my-public-channel')
    .listen('MyEventName', (e) => {
        console.log('ok cheikhena you do it from a public channel!');
        console.log(e);
    });
*/
