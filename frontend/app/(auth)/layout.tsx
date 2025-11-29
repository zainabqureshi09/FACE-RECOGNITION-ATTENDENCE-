export default function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-blue-500 to-indigo-700">
      <div className="w-full max-w-md rounded-xl bg-white/90 p-8 shadow-xl dark:bg-gray-800/90">
        {children}
      </div>
    </div>
  );
}
