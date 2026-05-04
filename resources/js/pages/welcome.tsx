import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CalendarCheck2,
    ShieldCheck,
    Stethoscope,
    Users,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard, login, register } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth } = usePage().props;
    const user = auth.user;
    const isAdmin = user?.role === 'admin';

    return (
        <>
            <Head title="Linked API" />

            <div className="min-h-screen bg-[radial-gradient(circle_at_top,rgba(20,184,166,0.12),transparent_30%),linear-gradient(to_bottom,#f8fafc,#eef2ff)] text-slate-950 dark:bg-[radial-gradient(circle_at_top,rgba(20,184,166,0.18),transparent_30%),linear-gradient(to_bottom,#020617,#0f172a)] dark:text-slate-50">
                <div className="mx-auto flex min-h-screen max-w-7xl flex-col px-6 py-8 lg:px-10">
                    <header className="flex items-center justify-between gap-4">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-[0.26em] text-teal-600 dark:text-teal-300">
                                Linked Health Platform
                            </p>
                            <h1 className="mt-2 text-xl font-semibold">
                                Medical booking and operations
                            </h1>
                        </div>

                        <div className="flex items-center gap-3">
                            {user ? (
                                <Button asChild>
                                    <Link href={isAdmin ? adminDashboard() : dashboard()}>
                                        Open dashboard
                                    </Link>
                                </Button>
                            ) : (
                                <>
                                    <Button variant="ghost" asChild>
                                        <Link href={login()}>Log in</Link>
                                    </Button>
                                    {canRegister ? (
                                        <Button asChild>
                                            <Link href={register()}>Create account</Link>
                                        </Button>
                                    ) : null}
                                </>
                            )}
                        </div>
                    </header>

                    <main className="flex flex-1 flex-col justify-center py-12 lg:py-16">
                        <div className="grid items-center gap-10 lg:grid-cols-[1.1fr_0.9fr]">
                            <section className="space-y-8">
                                <div className="space-y-5">
                                    <div className="inline-flex items-center rounded-full border border-teal-500/20 bg-teal-500/10 px-4 py-1.5 text-sm text-teal-700 dark:text-teal-200">
                                        Doctor, center, patient and booking management in one place
                                    </div>
                                    <h2 className="max-w-3xl text-4xl font-semibold tracking-tight sm:text-5xl">
                                        Coordinate healthcare visits with a fast admin workspace and structured booking flow.
                                    </h2>
                                    <p className="max-w-2xl text-base leading-7 text-slate-600 dark:text-slate-300">
                                        Linked helps medical centers, doctors, and patients stay connected through searchable directories, appointment booking, medical records, and an admin dashboard built for approvals and daily operations.
                                    </p>
                                </div>

                                <div className="flex flex-wrap gap-3">
                                    {user ? (
                                        <Button size="lg" asChild>
                                            <Link href={isAdmin ? adminDashboard() : dashboard()}>
                                                Continue to workspace
                                                <ArrowRight className="size-4" />
                                            </Link>
                                        </Button>
                                    ) : (
                                        <>
                                            <Button size="lg" asChild>
                                                <Link href={login()}>
                                                    Access platform
                                                    <ArrowRight className="size-4" />
                                                </Link>
                                            </Button>
                                            {canRegister ? (
                                                <Button size="lg" variant="outline" asChild>
                                                    <Link href={register()}>
                                                        Register as patient
                                                    </Link>
                                                </Button>
                                            ) : null}
                                        </>
                                    )}
                                </div>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Metric label="Doctors and centers" value="Verified directories" />
                                    <Metric label="Appointments" value="Searchable bookings" />
                                    <Metric label="Operations" value="Admin approval flow" />
                                </div>
                            </section>

                            <section className="grid gap-4 sm:grid-cols-2">
                                <FeatureCard
                                    icon={Stethoscope}
                                    title="Doctor management"
                                    description="Track listings, approve profiles, inspect visit volume, and review patient activity per doctor."
                                />
                                <FeatureCard
                                    icon={Building2}
                                    title="Center oversight"
                                    description="Manage centers, services, moderation status, and center-specific booking performance."
                                />
                                <FeatureCard
                                    icon={Users}
                                    title="Patient insights"
                                    description="Browse patient records, review visit history, and understand where patients received care."
                                />
                                <FeatureCard
                                    icon={CalendarCheck2}
                                    title="Booking control"
                                    description="Filter appointments by destination, date, and status across the whole platform."
                                />
                            </section>
                        </div>

                        <section className="mt-10 grid gap-4 lg:grid-cols-3">
                            <Card className="rounded-3xl border-white/50 bg-white/75 py-5 backdrop-blur dark:border-white/10 dark:bg-slate-900/70">
                                <CardHeader className="px-5">
                                    <div className="flex items-center gap-3">
                                        <ShieldCheck className="size-5 text-teal-600 dark:text-teal-300" />
                                        <CardTitle>Admin-ready foundation</CardTitle>
                                    </div>
                                </CardHeader>
                                <CardContent className="px-5 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                    Dedicated admin pages for doctors, centers, patients, and bookings with pagination, filters, detail screens, and moderation actions.
                                </CardContent>
                            </Card>

                            <Card className="rounded-3xl border-white/50 bg-white/75 py-5 backdrop-blur dark:border-white/10 dark:bg-slate-900/70">
                                <CardHeader className="px-5">
                                    <CardTitle>Healthcare-focused data model</CardTitle>
                                </CardHeader>
                                <CardContent className="px-5 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                    Built around doctors, patients, centers, services, schedules, time slots, bookings, search history, and medical records.
                                </CardContent>
                            </Card>

                            <Card className="rounded-3xl border-white/50 bg-white/75 py-5 backdrop-blur dark:border-white/10 dark:bg-slate-900/70">
                                <CardHeader className="px-5">
                                    <CardTitle>Inertia + Laravel workflow</CardTitle>
                                </CardHeader>
                                <CardContent className="px-5 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                    Server-driven pages with a React interface, typed Wayfinder routes, and a Laravel backend that is ready for feature expansion.
                                </CardContent>
                            </Card>
                        </section>
                    </main>
                </div>
            </div>
        </>
    );
}

function Metric({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-3xl border border-white/60 bg-white/80 px-5 py-4 backdrop-blur dark:border-white/10 dark:bg-slate-900/70">
            <p className="text-xs uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">
                {label}
            </p>
            <p className="mt-2 text-lg font-semibold">{value}</p>
        </div>
    );
}

function FeatureCard({
    icon: Icon,
    title,
    description,
}: {
    icon: typeof Stethoscope;
    title: string;
    description: string;
}) {
    return (
        <Card className="rounded-3xl border-white/60 bg-white/80 py-5 backdrop-blur dark:border-white/10 dark:bg-slate-900/70">
            <CardHeader className="px-5">
                <div className="flex size-11 items-center justify-center rounded-2xl bg-slate-900 text-white dark:bg-white dark:text-slate-900">
                    <Icon className="size-5" />
                </div>
                <CardTitle className="mt-3 text-lg">{title}</CardTitle>
            </CardHeader>
            <CardContent className="px-5 text-sm leading-6 text-slate-600 dark:text-slate-300">
                {description}
            </CardContent>
        </Card>
    );
}
