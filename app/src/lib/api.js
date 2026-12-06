import AsyncStorage from '@react-native-async-storage/async-storage';
import Constants from 'expo-constants';
import { Platform } from 'react-native';

// API base URL. Set EXPO_PUBLIC_API_URL (e.g. https://admin.yourdomain.in/api) when building,
// or "extra.apiUrl" in app.json. Falls back to the live Railway backend.
const DEFAULT_API = 'https://interior-expert-admin-production.up.railway.app/api';
export const API_URL = (process.env.EXPO_PUBLIC_API_URL || Constants.expoConfig?.extra?.apiUrl || DEFAULT_API).replace(/\/$/, '');

let token = null;
let onUnauthorized = null;

export async function loadToken() {
  token = await AsyncStorage.getItem('ie_token');
  return token;
}
export async function setToken(t) {
  token = t;
  if (t) await AsyncStorage.setItem('ie_token', t);
  else await AsyncStorage.removeItem('ie_token');
}
export function setUnauthorizedHandler(fn) {
  onUnauthorized = fn;
}

async function request(method, path, body, isForm) {
  const headers = { Accept: 'application/json' };
  if (token) headers.Authorization = 'Bearer ' + token;
  let payload;
  if (body && !isForm) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  } else if (isForm) {
    payload = body;
  }
  let res;
  try {
    res = await fetch(API_URL + '/' + path.replace(/^\//, ''), { method, headers, body: payload });
  } catch (e) {
    throw new Error('No internet / server not reachable');
  }
  let data = null;
  try {
    data = await res.json();
  } catch (e) {
    throw new Error('Server error (' + res.status + ')');
  }
  if (res.status === 401 && onUnauthorized) onUnauthorized();
  if (!res.ok) throw new Error(data?.error || 'Something went wrong');
  return data;
}

export const api = {
  get: (path) => request('GET', path),
  post: (path, body) => request('POST', path, body || {}),
  /** fields: object of strings; files: { fieldName: [{ uri, name, mimeType }] } */
  upload: async (path, fields = {}, files = {}) => {
    const fd = new FormData();
    Object.entries(fields).forEach(([k, v]) => {
      if (v !== undefined && v !== null) fd.append(k, String(v));
    });
    for (const [field, list] of Object.entries(files)) {
      for (const f of list || []) {
        if (!f?.uri) continue;
        const name = f.name || f.fileName || 'photo.jpg';
        const type = f.mimeType || f.type || (name.endsWith('.pdf') ? 'application/pdf' : 'image/jpeg');
        if (Platform.OS === 'web') {
          const blob = f.file || (await (await fetch(f.uri)).blob());
          fd.append(field, blob, name);
        } else {
          fd.append(field, { uri: f.uri, name, type });
        }
      }
    }
    return request('POST', path, fd, true);
  },
};
