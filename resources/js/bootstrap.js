import axios from 'axios';

window.axios = axios;

// Base URL for API calls and sensible defaults.
axios.defaults.baseURL = '/';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

export default axios;
