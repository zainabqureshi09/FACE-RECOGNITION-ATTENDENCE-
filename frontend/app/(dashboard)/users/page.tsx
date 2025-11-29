"use client";

import { useEffect, useState } from 'react';
import { phpApi } from '@/lib/api';

interface User {
  id: number;
  name: string;
  email: string;
  role: string;
}

export default function UsersPage() {
  const [users, setUsers] = useState<User[]>([]);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [role, setRole] = useState<'admin' | 'user'>('user');
  const [error, setError] = useState('');

  const load = () => {
    phpApi
      .get<User[]>('/api/users')
      .then((res) => setUsers(res.data))
      .catch((err) => setError(err.response?.data?.error || 'Failed to load'));
  };

  useEffect(() => {
    load();
  }, []);

  const createUser = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await phpApi.post('/api/users', { name, email, password, role });
      setName('');
      setEmail('');
      setPassword('');
      setRole('user');
      load();
    } catch (err: any) {
      setError(err.response?.data?.error || 'Create failed');
    }
  };

  const deleteUser = async (id: number) => {
    if (!confirm('Delete user?')) return;
    await phpApi.delete(`/api/users/${id}`);
    load();
  };

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-semibold">Users</h2>
      <form onSubmit={createUser} className="grid gap-2 rounded bg-white p-4 shadow dark:bg-gray-950 md:grid-cols-5">
        <input
          className="rounded border px-2 py-1"
          placeholder="Name"
          value={name}
          onChange={(e) => setName(e.target.value)}
        />
        <input
          className="rounded border px-2 py-1"
          placeholder="Email"
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <input
          className="rounded border px-2 py-1"
          placeholder="Password"
          type="password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        <select
          className="rounded border px-2 py-1"
          value={role}
          onChange={(e) => setRole(e.target.value as 'admin' | 'user')}
        >
          <option value="user">User</option>
          <option value="admin">Admin</option>
        </select>
        <button className="rounded bg-blue-600 px-3 py-1 text-white">Create</button>
        {error && <p className="col-span-5 text-sm text-red-600">{error}</p>}
      </form>
      <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
        <table className="min-w-full text-sm">
          <thead>
            <tr className="border-b text-left text-xs uppercase text-gray-500">
              <th className="px-2 py-2">ID</th>
              <th className="px-2 py-2">Name</th>
              <th className="px-2 py-2">Email</th>
              <th className="px-2 py-2">Role</th>
              <th className="px-2 py-2">Actions</th>
            </tr>
          </thead>
          <tbody>
            {users.map((u) => (
              <tr key={u.id} className="border-b last:border-0">
                <td className="px-2 py-1">{u.id}</td>
                <td className="px-2 py-1">{u.name}</td>
                <td className="px-2 py-1">{u.email}</td>
                <td className="px-2 py-1">{u.role}</td>
                <td className="px-2 py-1">
                  <button
                    onClick={() => deleteUser(u.id)}
                    className="rounded bg-red-600 px-2 py-1 text-xs text-white"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
