"use client";

import dynamic from 'next/dynamic';
import { useState } from 'react';
import { phpApi } from '@/lib/api';

const QrReader = dynamic(() => import('react-qr-reader'), { ssr: false });

export default function QrAttendancePage() {
  const [message, setMessage] = useState('');

  const handleScan = async (data: string | null) => {
    if (!data) return;
    try {
      const res = await phpApi.post('/api/qr/validate', { qr: data });
      setMessage(`Attendance marked for user ${res.data.user_id} at ${res.data.date} ${res.data.time}`);
    } catch (err: any) {
      setMessage(err.response?.data?.error || 'Validation failed');
    }
  };

  const handleError = (err: any) => {
    console.error(err);
  };

  return (
    <div className="space-y-4">
      <h2 className="text-2xl font-semibold">QR Attendance</h2>
      <div className="max-w-sm">
        <QrReader onScan={handleScan} onError={handleError} />
      </div>
      {message && <p className="text-sm text-blue-700 dark:text-blue-300">{message}</p>}
    </div>
  );
}
