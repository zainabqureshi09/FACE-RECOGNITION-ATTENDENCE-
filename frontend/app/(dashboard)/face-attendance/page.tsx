"use client";

import { useRef, useState } from 'react';
import Webcam from 'react-webcam';
import { pyApi } from '@/lib/api';

export default function FaceAttendancePage() {
  const webcamRef = useRef<Webcam | null>(null);
  const [message, setMessage] = useState('');
  const [loading, setLoading] = useState(false);

  const capture = async () => {
    if (!webcamRef.current) return;
    const imageSrc = webcamRef.current.getScreenshot();
    if (!imageSrc) return;

    const blob = await (await fetch(imageSrc)).blob();
    const formData = new FormData();
    formData.append('image', blob, 'capture.jpg');

    setLoading(true);
    setMessage('');
    try {
      const { data } = await pyApi.post('/mark-attendance-face', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setMessage(`${data.message} (user ${data.user_id}, conf ${data.confidence?.toFixed(2)})`);
    } catch (err: any) {
      setMessage(err.response?.data?.detail || 'Failed to mark attendance');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="space-y-4">
      <h2 className="text-2xl font-semibold">Face Attendance</h2>
      <div className="flex flex-col items-center gap-4 md:flex-row">
        <Webcam
          ref={webcamRef}
          screenshotFormat="image/jpeg"
          className="h-64 w-64 rounded bg-black object-cover"
        />
        <button
          onClick={capture}
          disabled={loading}
          className="rounded bg-blue-600 px-4 py-2 font-semibold text-white disabled:opacity-50"
        >
          {loading ? 'Processing...' : 'Capture & Mark Attendance'}
        </button>
      </div>
      {message && <p className="text-sm text-blue-700 dark:text-blue-300">{message}</p>}
    </div>
  );
}
