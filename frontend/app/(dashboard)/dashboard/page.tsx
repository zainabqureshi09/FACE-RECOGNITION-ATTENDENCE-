"use client";

import { useEffect, useState } from 'react';
import { phpApi } from '@/lib/api';

interface AttendanceRow {
  id: number;
  user_id: number;
  name: string;
  method: string;
  date: string;
  status: string;
}

export default function DashboardPage() {
  const [recent, setRecent] = useState<AttendanceRow[]>([]);

  useEffect(() => {
    phpApi
      .get<AttendanceRow[]>('/api/attendance', { params: { limit: 10 } })
      .then((res) => setRecent(res.data))
      .catch(() => {});
  }, []);

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-semibold">Dashboard</h2>
      <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
          <h3 className="text-sm font-medium text-gray-500">Total Records (sample)</h3>
          <p className="mt-2 text-2xl font-bold">{recent.length}</p>
        </div>
        <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
          <h3 className="text-sm font-medium text-gray-500">Face vs QR</h3>
          <p className="mt-2 text-sm text-gray-700 dark:text-gray-300">Add chart with react-chartjs-2</p>
        </div>
        <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
          <h3 className="text-sm font-medium text-gray-500">Today Status</h3>
          <p className="mt-2 text-sm text-gray-700 dark:text-gray-300">Daily stats placeholder</p>
        </div>
      </div>
      <div className="rounded bg-white p-4 shadow dark:bg-gray-950">
        <h3 className="mb-4 text-lg font-semibold">Recent Attendance</h3>
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b text-left text-xs uppercase text-gray-500">
                <th className="px-2 py-2">User</th>
                <th className="px-2 py-2">Method</th>
                <th className="px-2 py-2">Date</th>
                <th className="px-2 py-2">Status</th>
              </tr>
            </thead>
            <tbody>
              {recent.map((r) => (
                <tr key={r.id} className="border-b last:border-0">
                  <td className="px-2 py-1">{r.name}</td>
                  <td className="px-2 py-1">{r.method}</td>
                  <td className="px-2 py-1">{r.date}</td>
                  <td className="px-2 py-1">{r.status}</td>
                </tr>
              ))}
              {recent.length === 0 && (
                <tr>
                  <td colSpan={4} className="px-2 py-4 text-center text-gray-500">
                    No data yet.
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
