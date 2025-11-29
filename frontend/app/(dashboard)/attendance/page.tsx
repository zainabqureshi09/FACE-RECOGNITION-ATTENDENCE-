"use client";

import { useEffect, useState } from 'react';
import { phpApi } from '@/lib/api';

interface AttendanceRow {
  id: number;
  user_id: number;
  name: string;
  email: string;
  method: string;
  date: string;
  time: string;
  status: string;
}

export default function AttendancePage() {
  const [rows, setRows] = useState<AttendanceRow[]>([]);
  const [userId, setUserId] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [method, setMethod] = useState('');
  const [status, setStatus] = useState('');

  const load = () => {
    phpApi
      .get<AttendanceRow[]>('/api/attendance', {
        params: { user_id: userId || undefined, date_from: dateFrom || undefined, date_to: dateTo || undefined, method: method || undefined, status: status || undefined },
      })
      .then((res) => setRows(res.data))
      .catch(() => {});
  };

  useEffect(() => {
    load();
  }, []);

  return (
    <div className="space-y-4">
      <h2 className="text-2xl font-semibold">Attendance</h2>
      <div className="grid gap-2 rounded bg-white p-4 shadow dark:bg-gray-950 md:grid-cols-6">
        <input
          className="rounded border px-2 py-1"
          placeholder="User ID"
          value={userId}
          onChange={(e) => setUserId(e.target.value)}
        />
        <input
          type="date"
          className="rounded border px-2 py-1"
          value={dateFrom}
          onChange={(e) => setDateFrom(e.target.value)}
        />
        <input
          type="date"
          className="rounded border px-2 py-1"
          value={dateTo}
          onChange={(e) => setDateTo(e.target.value)}
        />
        <select className="rounded border px-2 py-1" value={method} onChange={(e) => setMethod(e.target.value)}>
          <option value="">Any method</option>
          <option value="face">Face</option>
          <option value="qr">QR</option>
        </select>
        <select className="rounded border px-2 py-1" value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Any status</option>
          <option value="present">Present</option>
          <option value="late">Late</option>
          <option value="absent">Absent</option>
        </select>
        <button onClick={load} className="rounded bg-blue-600 px-3 py-1 text-white">
          Filter
        </button>
        <a
          href={`${process.env.NEXT_PUBLIC_PHP_API_URL || 'http://localhost:8000'}/api/attendance/export`}
          className="mt-2 text-sm text-blue-700"
        >
          Export CSV
        </a>
      </div>
      <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b text-left text-xs uppercase text-gray-500">
                <th className="px-2 py-2">User</th>
                <th className="px-2 py-2">Email</th>
                <th className="px-2 py-2">Method</th>
                <th className="px-2 py-2">Date</th>
                <th className="px-2 py-2">Time</th>
                <th className="px-2 py-2">Status</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.id} className="border-b last:border-0">
                  <td className="px-2 py-1">{r.name}</td>
                  <td className="px-2 py-1">{r.email}</td>
                  <td className="px-2 py-1">{r.method}</td>
                  <td className="px-2 py-1">{r.date}</td>
                  <td className="px-2 py-1">{r.time}</td>
                  <td className="px-2 py-1">{r.status}</td>
                </tr>
              ))}
              {rows.length === 0 && (
                <tr>
                  <td colSpan={6} className="px-2 py-4 text-center text-gray-500">
                    No records.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
