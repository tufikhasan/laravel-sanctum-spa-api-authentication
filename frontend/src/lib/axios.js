import axios from "axios";

const api = axios.create({
  baseURL: import.meta.env.VITE_BASE_URL,
  withCredentials: true,
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
});

// Add XSRF token to requests from cookie
api.interceptors.request.use(config => {
  const token = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1];
  if (token) config.headers["X-XSRF-TOKEN"] = decodeURIComponent(token);
  return config;
});

export default api;
