import { Link } from '@inertiajs/react';
import {
    Activity,
    Building2,
    CalendarDays,
    LayoutDashboard,
    Stethoscope,
    Users,
} from 'lucide-react';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes/admin';
import { index as bookingsIndex } from '@/routes/admin/bookings';
import { index as centersIndex } from '@/routes/admin/centers';
import { index as doctorsIndex } from '@/routes/admin/doctors';
import { index as patientsIndex } from '@/routes/admin/patients';
import { useCurrentUrl } from '@/hooks/use-current-url';

const items = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutDashboard },
    { title: 'Doctors', href: doctorsIndex(), icon: Stethoscope },
    { title: 'Centers', href: centersIndex(), icon: Building2 },
    { title: 'Patients', href: patientsIndex(), icon: Users },
    { title: 'Bookings', href: bookingsIndex(), icon: CalendarDays },
];

export default function AdminLayout({ children }: { children: React.ReactNode }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <div className="min-h-screen bg-background text-foreground">
            <div className="mx-auto flex min-h-screen w-full max-w-[1600px] flex-col lg:flex-row">
                <aside className="border-b border-border bg-card/70 px-4 py-5 backdrop-blur lg:sticky lg:top-0 lg:h-screen lg:w-72 lg:border-r lg:border-b-0 lg:px-5">
                    <div className="flex items-center gap-3 px-2">
                        <div className="flex size-11 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-sm">
                            <Activity className="size-5" />
                        </div>
                        <div>
                            <p className="text-sm font-semibold">Linked Admin</p>
                            <p className="text-xs text-muted-foreground">
                                Operations dashboard
                            </p>
                        </div>
                    </div>

                    <nav className="mt-8 grid gap-2">
                        {items.map((item) => {
                            const active = isCurrentUrl(item.href);

                            return (
                                <Link
                                    key={item.title}
                                    href={item.href}
                                    prefetch
                                    className={cn(
                                        'flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-medium transition-colors',
                                        active
                                            ? 'bg-primary text-primary-foreground shadow-sm'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                                    )}
                                >
                                    <item.icon className="size-4" />
                                    <span>{item.title}</span>
                                </Link>
                            );
                        })}
                    </nav>
                </aside>

                <main className="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    {children}
                </main>
            </div>
        </div>
    );
}

export { AdminPagination };
