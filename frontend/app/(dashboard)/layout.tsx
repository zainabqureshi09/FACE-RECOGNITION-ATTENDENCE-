"use client";

import Link from 'next/link';
import { useRouter, usePathname } from 'next/navigation';

const links = [
  { href: '/dashboard', label: 'Overview' },
  { href: '/users', label: 'Users' },
  { href: '/attendance', label: 'Attendance' },
  { href: '/face-attendance', label: 'Face Attendance' },
  { href: '/qr-attendance', label: 'QR Attendance' },
];

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();

  const logout = () => {
    if (typeof window !== 'undefined') {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
    }
    router.push('/login');
  };

  return (
    <div className="flex min-h-screen bg-gray-100 dark:bg-gray-900">
      <aside className="w-60 bg-white p-4 shadow dark:bg-gray-950">
        <h1 className="mb-6 text-xl font-bold">Attendance</h1>
        <nav className="space-y-2">
          {links.map((l) => (
            <Link
              key={l.href}
              href={l.href}
              className={`block rounded px-3 py-2 text-sm font-medium ${
                pathname === l.href
                  ? 'bg-blue-600 text-white'
                  : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800'
              }`}
            >
              {l.label}
            </Link>
          ))}
        </nav>
        <button
          onClick={logout}
          className="mt-6 w-full rounded bg-red-600 py-2 text-sm font-semibold text-white hover:bg-red-700"
        >
          Logout
        </button>
      </aside>
      <main className="flex-1 p-6">
        {children}
      </main>
    </div>
  );
}
