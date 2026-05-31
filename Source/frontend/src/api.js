const API_URL = 'http://127.0.0.1:3000';

async function request(path, token, options = {}) {
  let response;

  try {
    response = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
        ...options.headers,
      },
    });
  } catch {
    throw new Error('Сервер не отвечает. Запустите backend командой npm run backend или весь проект командой npm run dev.');
  }

  const data = await response.json().catch(() => null);
  if (!response.ok) {
    throw new Error(data?.error?.message || `Ошибка запроса ${response.status}`);
  }

  return data;
}

export const api = {
  login: (email, password) =>
    request('/auth/login', null, {
      method: 'POST',
      body: JSON.stringify({ email, password }),
    }),
  users: () => request('/users'),
  userById: (id) => request(`/users/${id}`),
  createUser: (token, body) =>
    request('/users', token, {
      method: 'POST',
      body: JSON.stringify(body),
    }),
  updateUser: (token, id, body) =>
    request(`/users/${id}`, token, {
      method: 'PATCH',
      body: JSON.stringify(body),
    }),
  deleteUser: (token, id) =>
    request(`/users/${id}`, token, {
      method: 'DELETE',
    }),
  engines: (token) => request('/engines', token),
  createEngine: (token, body) =>
    request('/engines', token, {
      method: 'POST',
      body: JSON.stringify(body),
    }),
  updateEngine: (token, id, body) =>
    request(`/engines/${id}`, token, {
      method: 'PATCH',
      body: JSON.stringify(body),
    }),
  deleteEngine: (token, id) =>
    request(`/engines/${id}`, token, {
      method: 'DELETE',
    }),
  requests: (token) => request('/requests', token),
  createRequest: (token, body) =>
    request('/requests', token, {
      method: 'POST',
      body: JSON.stringify(body),
    }),
  deleteRequest: (token, id) =>
    request(`/requests/${id}`, token, {
      method: 'DELETE',
    }),
  summary: (token) => request('/stats/summary', token),
};
