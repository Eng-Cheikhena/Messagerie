import _ from "lodash";
import axios from "axios";
import Echo from "laravel-echo";

window._ = _;
window.axios = axios;

window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute("content");

window.Echo = new Echo({
    broadcaster: "reverb",
    key: process.env.MIX_REVERB_APP_KEY,
    wsHost: process.env.MIX_REVERB_SERVER_HOST || window.location.hostname,
    wsPort: process.env.MIX_REVERB_SERVER_PORT || 6001,
    wssPort: process.env.MIX_REVERB_SERVER_PORT || 443,
    forceTLS: process.env.MIX_REVERB_SERVER_SCHEME === "https",
    enabledTransports: ["ws", "wss"],

    authEndpoint: "/broadcasting/auth",
    auth: {
        headers: {
            "X-CSRF-TOKEN": csrfToken,
        },
    },
});
