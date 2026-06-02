import { useEffect, useMemo, useState } from 'react';
import { api } from './api.js';
import heroUrl from './assets/engine-hero.png';
import logoUrl from './assets/motorhub-logo.png';

const fuelLabels = {
  any: 'Любое топливо',
  gasoline: 'Бензин',
  diesel: 'Дизель',
  electric: 'Электрический',
  hybrid: 'Гибридный',
};

const purposeLabels = {
  any: 'Любое назначение',
  car: 'Легковой авто',
  truck: 'Грузовой транспорт',
  special: 'Спецтехника',
  generator: 'Генератор',
};

const statusLabels = {
  available: 'Доступен',
  order: 'Под заказ',
  unavailable: 'Недоступен',
};

const defaultFilters = {
  fuelType: 'any',
  minPowerHp: 100,
  maxBudget: 500000,
  purpose: 'any',
};

const emptyEngine = {
  manufacturer: '',
  model: '',
  fuelType: 'gasoline',
  powerHp: '',
  volumeLiters: '',
  purpose: 'car',
  price: '',
  status: 'available',
};

export function App() {
  const [session, setSession] = useState(() => readLocal('motorhub.session', null));
  const [view, setView] = useState(() => localStorage.getItem('motorhub.view') || 'home');
  const [authMode, setAuthMode] = useState('login');
  const [filters, setFilters] = useState(() => readLocal('motorhub.filters', defaultFilters));
  const [engines, setEngines] = useState([]);
  const [users, setUsers] = useState([]);
  const [requests, setRequests] = useState([]);
  const [summary, setSummary] = useState(null);
  const [compareIds, setCompareIds] = useState([]);
  const [engineForm, setEngineForm] = useState(emptyEngine);
  const [editingEngineId, setEditingEngineId] = useState(null);
  const [userForm, setUserForm] = useState({ name: '', email: '', password: '', age: '', role: 'USER' });
  const [editingUserId, setEditingUserId] = useState(null);
  const [message, setMessage] = useState('');

  const token = session?.token;
  const isAdmin = session?.user?.role === 'ADMIN';

  const foundEngines = useMemo(() => {
    return engines
      .filter((engine) => engine.status !== 'unavailable')
      .filter((engine) => filters.fuelType === 'any' || engine.fuelType === filters.fuelType)
      .filter((engine) => filters.purpose === 'any' || engine.purpose === filters.purpose)
      .filter((engine) => Number(engine.powerHp) >= Number(filters.minPowerHp || 0))
      .filter((engine) => Number(engine.price) <= Number(filters.maxBudget || 0))
      .sort((a, b) => Number(a.price) - Number(b.price));
  }, [engines, filters]);

  const comparedEngines = engines.filter((engine) => compareIds.includes(engine.id));

  useEffect(() => {
    if (session) {
      localStorage.setItem('motorhub.session', JSON.stringify(session));
    } else {
      localStorage.removeItem('motorhub.session');
    }
  }, [session]);

  useEffect(() => {
    localStorage.setItem('motorhub.view', view);
  }, [view]);

  useEffect(() => {
    localStorage.setItem('motorhub.filters', JSON.stringify(filters));
  }, [filters]);

  useEffect(() => {
    if (session) {
      loadData();
    }
  }, [session]);

  async function loadData() {
    try {
      const [engineData, requestData] = await Promise.all([api.engines(token), api.requests(token)]);
      setEngines(engineData);
      setRequests(requestData);

      if (isAdmin) {
        const [userData, summaryData] = await Promise.all([api.users(), api.summary(token)]);
        setUsers(userData);
        setSummary(summaryData);
      }
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function login(event) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    try {
      const nextSession = await api.login(form.get('email'), form.get('password'));
      setSession(nextSession);
      setView('home');
      setMessage('');
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function register(event) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const email = form.get('email');
    const password = form.get('password');

    try {
      await api.createUser(null, {
        name: form.get('name'),
        email,
        password,
        age: form.get('age'),
        role: 'USER',
      });
      const nextSession = await api.login(email, password);
      setSession(nextSession);
      setView('home');
      setMessage('');
    } catch (error) {
      setMessage(error.message);
    }
  }

  function logout() {
    setSession(null);
    setEngines([]);
    setRequests([]);
    setCompareIds([]);
  }

  function changeFilter(name, value) {
    setFilters((current) => ({ ...current, [name]: value }));
  }

  function toggleCompare(id) {
    setCompareIds((current) => {
      if (current.includes(id)) {
        return current.filter((item) => item !== id);
      }
      if (current.length >= 3) {
        setMessage('Можно сравнить не больше 3 двигателей');
        return current;
      }
      return [...current, id];
    });
  }

  async function saveRequest() {
    try {
      await api.createRequest(token, {
        ...filters,
        minPowerHp: Number(filters.minPowerHp),
        maxBudget: Number(filters.maxBudget),
        matchedEngineIds: compareIds.length ? compareIds : foundEngines.map((engine) => engine.id),
      });
      setMessage('');
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function saveEngine(event) {
    event.preventDefault();
    try {
      const body = {
        ...engineForm,
        powerHp: Number(engineForm.powerHp),
        volumeLiters: engineForm.volumeLiters === '' ? null : Number(engineForm.volumeLiters),
        price: Number(engineForm.price),
      };
      if (editingEngineId) {
        await api.updateEngine(token, editingEngineId, body);
        setMessage('Двигатель изменен');
      } else {
        await api.createEngine(token, body);
        setMessage('Двигатель добавлен');
      }
      setEngineForm(emptyEngine);
      setEditingEngineId(null);
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function deleteEngine(id) {
    try {
      await api.deleteEngine(token, id);
      setMessage('Двигатель удален');
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function saveUser(event) {
    event.preventDefault();
    try {
      const body = {
        ...userForm,
        age: userForm.age === '' ? null : Number(userForm.age),
      };
      if (editingUserId) {
        if (!body.password) {
          delete body.password;
        }
        await api.updateUser(token, editingUserId, body);
        setMessage('Пользователь изменен');
      } else {
        await api.createUser(token, body);
        setMessage('Пользователь добавлен');
      }
      setUserForm({ name: '', email: '', password: '', age: '', role: 'USER' });
      setEditingUserId(null);
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function deleteUser(id) {
    try {
      await api.deleteUser(token, id);
      setMessage('Пользователь удален');
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function deleteRequest(id) {
    try {
      await api.deleteRequest(token, id);
      setMessage('');
      await loadData();
    } catch (error) {
      setMessage(error.message);
    }
  }

  function startEditEngine(engine) {
    setEditingEngineId(engine.id);
    setEngineForm({
      manufacturer: engine.manufacturer,
      model: engine.model,
      fuelType: engine.fuelType,
      powerHp: engine.powerHp,
      volumeLiters: engine.volumeLiters ?? '',
      purpose: engine.purpose,
      price: engine.price,
      status: engine.status,
    });
    setView('admin');
  }

  function startEditUser(user) {
    setEditingUserId(user.id);
    setUserForm({
      name: user.name,
      email: user.email,
      password: '',
      age: user.age ?? '',
      role: user.role,
    });
    setView('admin');
  }

  if (!session) {
    return (
      <main className="login-page">
        <section className="login-card">
          <MotorLogo large />
          <p>Подбор двигателя по параметрам</p>
          <div className="auth-tabs">
            <button className={authMode === 'login' ? 'active' : ''} onClick={() => setAuthMode('login')}>Вход</button>
            <button className={authMode === 'register' ? 'active' : ''} onClick={() => setAuthMode('register')}>Регистрация</button>
          </div>
          {authMode === 'login' ? (
            <form onSubmit={login} className="form">
              <input name="email" type="email" placeholder="Email" required />
              <input name="password" type="password" placeholder="Пароль" required />
              <button className="primary">Войти</button>
            </form>
          ) : (
            <form onSubmit={register} className="form">
              <input name="name" placeholder="Имя" required />
              <input name="email" type="email" placeholder="Email" required />
              <input name="password" type="password" placeholder="Пароль" required />
              <input name="age" type="number" placeholder="Возраст" />
              <button className="primary">Создать аккаунт</button>
            </form>
          )}
          {message && <p className="alert">{message}</p>}
        </section>
      </main>
    );
  }

  return (
    <div className="app">
      <header className="topbar">
        <div>
          <MotorLogo />
          <p>{session.user.name} · {session.user.role === 'ADMIN' ? 'Администратор' : 'Пользователь'}</p>
        </div>
        <div className="top-actions">
          <button className={view === 'home' ? 'active' : ''} onClick={() => setView('home')}>Главная</button>
          <button className={view === 'selection' ? 'active' : ''} onClick={() => setView('selection')}>Подбор</button>
          {isAdmin && <button className={view === 'admin' ? 'active' : ''} onClick={() => setView('admin')}>Админ</button>}
          <button onClick={logout}>Выйти</button>
        </div>
      </header>

      {message && <p className="alert">{message}</p>}

      {view === 'home' && <HomePage onSelect={() => setView('selection')} />}

      {view === 'selection' && (
        <main className="layout">
          <section className="panel filters">
            <h2>Параметры</h2>
            <label>Топливо<select value={filters.fuelType} onChange={(e) => changeFilter('fuelType', e.target.value)}>{options(fuelLabels)}</select></label>
            <label>Мин. мощность<input type="number" value={filters.minPowerHp} onChange={(e) => changeFilter('minPowerHp', e.target.value)} /></label>
            <label>Бюджет<input type="number" value={filters.maxBudget} onChange={(e) => changeFilter('maxBudget', e.target.value)} /></label>
            <label>Назначение<select value={filters.purpose} onChange={(e) => changeFilter('purpose', e.target.value)}>{options(purposeLabels)}</select></label>
            <button className="primary" onClick={saveRequest}>Сохранить запрос</button>
          </section>

          <section className="panel">
            <h2>Подходящие двигатели</h2>
            <Compare engines={comparedEngines} onRemove={toggleCompare} />
            <p className="muted">Найдено: {foundEngines.length}</p>
            <div className="cards">
              {foundEngines.map((engine) => (
                <EngineCard
                  key={engine.id}
                  engine={engine}
                  selected={compareIds.includes(engine.id)}
                  onCompare={toggleCompare}
                  onEdit={isAdmin ? startEditEngine : null}
                  onDelete={isAdmin ? deleteEngine : null}
                />
              ))}
            </div>

            <h2>Сохраненные запросы</h2>
            <RequestsTable requests={requests} engines={engines} onDelete={deleteRequest} />
          </section>
        </main>
      )}

      {view === 'admin' && isAdmin && (
        <main className="admin-grid">
          <section className="panel">
            <h2>{editingEngineId ? 'Изменить двигатель' : 'Добавить двигатель'}</h2>
            <EngineForm form={engineForm} setForm={setEngineForm} onSubmit={saveEngine} />
            {editingEngineId && <button onClick={() => { setEditingEngineId(null); setEngineForm(emptyEngine); }}>Отмена</button>}
          </section>

          <section className="panel">
            <h2>{editingUserId ? 'Изменить пользователя' : 'Добавить пользователя'}</h2>
            <UserForm form={userForm} setForm={setUserForm} onSubmit={saveUser} editing={Boolean(editingUserId)} />
            {editingUserId && <button onClick={() => { setEditingUserId(null); setUserForm({ name: '', email: '', password: '', age: '', role: 'USER' }); }}>Отмена</button>}
          </section>

          <section className="panel wide">
            <h2>Двигатели</h2>
            <EngineTable engines={engines} onEdit={startEditEngine} onDelete={deleteEngine} />
          </section>

          <section className="panel wide">
            <h2>Пользователи</h2>
            <UsersTable users={users} onEdit={startEditUser} onDelete={deleteUser} />
          </section>

          <section className="panel wide">
            <h2>Все запросы</h2>
            {summary && (
              <p className="summary">
                Пользователей: {summary.users} · Двигателей: {summary.engines} · Запросов: {summary.requests} · Событий аудита: {summary.auditEvents}
              </p>
            )}
            <RequestsTable requests={requests} engines={engines} onDelete={deleteRequest} />
          </section>
        </main>
      )}

      <footer className="footer">
        <span>MotorHub</span>
        <span>Все права защищены, 2026</span>
      </footer>
    </div>
  );
}

function HomePage({ onSelect }) {
  return (
    <main className="home">
      <section className="home-text">
        <h1>Подбор двигателя без лишних расчетов</h1>
        <p>
          MotorHub помогает выбрать двигатель по основным параметрам: типу топлива,
          мощности, назначению и бюджету. Пользователь задает требования, а сервис
          показывает подходящие варианты из каталога.
        </p>
        <p>
          В приложении можно сравнить несколько двигателей, сохранить запрос подбора
          и вернуться к нему позже. Администратор дополнительно управляет каталогом,
          пользователями и сохраненными заявками.
        </p>
        <button className="primary" onClick={onSelect}>Перейти к подбору</button>
      </section>
      <img className="home-image" src={heroUrl} alt="Двигатель автомобиля" />
    </main>
  );
}

function MotorLogo({ large = false }) {
  return (
    <div className={large ? 'logo logo-large' : 'logo'}>
      <img src={logoUrl} alt="MotorHub" />
    </div>
  );
}

function EngineCard({ engine, selected, onCompare, onEdit, onDelete }) {
  return (
    <article className="card">
      <div className="card-head">
        <span className="badge">{fuelLabels[engine.fuelType]}</span>
        <span className={`status ${engine.status}`}>{statusLabels[engine.status]}</span>
      </div>
      <h3>{engine.manufacturer} {engine.model}</h3>
      <p>{purposeLabels[engine.purpose]}</p>
      <div className="power"><span style={{ width: `${Math.min(Number(engine.powerHp) / 2.5, 100)}%` }} /></div>
      <p>Мощность: {engine.powerHp} л.с.</p>
      <p>Объем: {engine.volumeLiters || '-'} л</p>
      <p>Цена: {money(engine.price)}</p>
      <div className="actions">
        {onCompare && <button className={selected ? 'active' : ''} onClick={() => onCompare(engine.id)}>{selected ? 'В сравнении' : 'Сравнить'}</button>}
        {onEdit && <button onClick={() => onEdit(engine)}>Изменить</button>}
        {onDelete && <button onClick={() => onDelete(engine.id)}>Удалить</button>}
      </div>
    </article>
  );
}

function Compare({ engines, onRemove }) {
  return (
    <div className="compare">
      <b>Сравнение:</b>
      {engines.length === 0 && <span> выберите до 3 двигателей</span>}
      {engines.map((engine) => (
        <button key={engine.id} onClick={() => onRemove(engine.id)}>
          {engine.model}: {engine.powerHp} л.с., {money(engine.price)}
        </button>
      ))}
    </div>
  );
}

function EngineForm({ form, setForm, onSubmit }) {
  return (
    <form className="form" onSubmit={onSubmit}>
      <input placeholder="Производитель" value={form.manufacturer} onChange={(e) => setForm({ ...form, manufacturer: e.target.value })} required />
      <input placeholder="Модель" value={form.model} onChange={(e) => setForm({ ...form, model: e.target.value })} required />
      <select value={form.fuelType} onChange={(e) => setForm({ ...form, fuelType: e.target.value })}>{options(fuelLabels, false)}</select>
      <input type="number" placeholder="Мощность" value={form.powerHp} onChange={(e) => setForm({ ...form, powerHp: e.target.value })} required />
      <input type="number" step="0.1" placeholder="Объем" value={form.volumeLiters} onChange={(e) => setForm({ ...form, volumeLiters: e.target.value })} />
      <select value={form.purpose} onChange={(e) => setForm({ ...form, purpose: e.target.value })}>{options(purposeLabels, false)}</select>
      <input type="number" placeholder="Цена" value={form.price} onChange={(e) => setForm({ ...form, price: e.target.value })} required />
      <select value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>{options(statusLabels, false)}</select>
      <button className="primary">Сохранить</button>
    </form>
  );
}

function UserForm({ form, setForm, onSubmit, editing }) {
  return (
    <form className="form" onSubmit={onSubmit}>
      <input placeholder="Имя" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
      <input type="email" placeholder="Email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required />
      <input placeholder={editing ? 'Новый пароль, если нужен' : 'Пароль'} value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required={!editing} />
      <input type="number" placeholder="Возраст" value={form.age} onChange={(e) => setForm({ ...form, age: e.target.value })} />
      <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value })}>
        <option value="USER">Пользователь</option>
        <option value="ADMIN">Администратор</option>
      </select>
      <button className="primary">Сохранить</button>
    </form>
  );
}

function EngineTable({ engines, onEdit, onDelete }) {
  return (
    <table>
      <thead><tr><th>Двигатель</th><th>Топливо</th><th>Мощность</th><th>Цена</th><th>Статус</th><th /></tr></thead>
      <tbody>
        {engines.map((engine) => (
          <tr key={engine.id}>
            <td>{engine.manufacturer} {engine.model}</td>
            <td>{fuelLabels[engine.fuelType]}</td>
            <td>{engine.powerHp} л.с.</td>
            <td>{money(engine.price)}</td>
            <td>{statusLabels[engine.status]}</td>
            <td><button onClick={() => onEdit(engine)}>Изменить</button> <button onClick={() => onDelete(engine.id)}>Удалить</button></td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}

function UsersTable({ users, onEdit, onDelete }) {
  return (
    <table>
      <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Возраст</th><th>Роль</th><th /></tr></thead>
      <tbody>
        {users.map((user) => (
          <tr key={user.id}>
            <td>{user.id}</td>
            <td>{user.name}</td>
            <td>{user.email}</td>
            <td>{user.age || '-'}</td>
            <td>{user.role}</td>
            <td><button onClick={() => onEdit(user)}>Изменить</button> <button onClick={() => onDelete(user.id)}>Удалить</button></td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}

function RequestsTable({ requests, engines, onDelete }) {
  return (
    <table>
      <thead><tr><th>ID</th><th>Параметры</th><th>Двигатели</th><th>Дата</th><th /></tr></thead>
      <tbody>
        {requests.map((request) => (
          <tr key={request.id}>
            <td>{request.id}</td>
            <td>{fuelLabels[request.fuelType]}, от {request.minPowerHp} л.с., до {money(request.maxBudget)}</td>
            <td>{request.matchedEngineIds.map((id) => engines.find((engine) => engine.id === id)?.model || id).join(', ')}</td>
            <td>{new Date(request.createdAt).toLocaleDateString('ru-RU')}</td>
            <td><button onClick={() => onDelete(request.id)}>Удалить</button></td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}

function options(labels, includeAny = true) {
  return Object.entries(labels)
    .filter(([value]) => includeAny || value !== 'any')
    .map(([value, label]) => <option key={value} value={value}>{label}</option>);
}

function readLocal(key, fallback) {
  try {
    return JSON.parse(localStorage.getItem(key)) || fallback;
  } catch {
    return fallback;
  }
}

function money(value) {
  return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 }).format(Number(value));
}
