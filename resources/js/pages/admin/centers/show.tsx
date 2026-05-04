import { Head, Link } from '@inertiajs/react';
import CenterController from '@/actions/App/Http/Controllers/Admin/CenterController';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { edit as centersEdit } from '@/routes/admin/centers';

type Props = {
    center: {
        id: number;
        name: string;
        manager_name: string | null;
        email: string | null;
        phone: string | null;
        type: string;
        license_number: string | null;
        phone_public: string | null;
        description: string | null;
        address: string | null;
        city: string | null;
        rating: string;
        reviews_count: number;
        is_active: boolean;
        moderation_status: string;
        services: Array<{ name: string | null; price: string | null; duration_minutes: number | null; is_active: boolean }>;
    };
    patients: Array<{ id: number; full_name: string; email: string; last_visit: string; visits_count: number }>;
    stats: Record<string, number>;
};

export default function CenterShow({ center, patients, stats }: Props) {
    return (
        <>
            <Head title={center.name} />

            <div className="space-y-8">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div className="space-y-2">
                        <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Center profile</p>
                        <h1 className="text-3xl font-semibold tracking-tight">{center.name}</h1>
                        <div className="flex flex-wrap items-center gap-2">
                            <AdminStatusBadge value={center.moderation_status} />
                            <span className="text-sm capitalize text-muted-foreground">{center.type.replace('_', ' ')}</span>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild><Link href={centersEdit(center.id)}>Edit center</Link></Button>
                        <form {...CenterController.approve.form(center.id)}><Button type="submit">Approve</Button></form>
                        <form {...CenterController.reject.form(center.id)}><Button type="submit" variant="destructive">Reject</Button></form>
                    </div>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total bookings" value={stats.total_bookings} />
                    <AdminStatCard label="Completed visits" value={stats.completed_bookings} />
                    <AdminStatCard label="Unique patients" value={stats.unique_patients} />
                    <AdminStatCard label="Services" value={stats.services_count} />
                </div>

                <div className="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
                    <Card className="rounded-3xl py-5">
                        <CardHeader className="px-5"><CardTitle>Center details</CardTitle></CardHeader>
                        <CardContent className="grid gap-4 px-5 sm:grid-cols-2">
                            <Detail label="Manager" value={center.manager_name} />
                            <Detail label="Email" value={center.email} />
                            <Detail label="Phone" value={center.phone} />
                            <Detail label="Public phone" value={center.phone_public} />
                            <Detail label="License" value={center.license_number} />
                            <Detail label="City" value={center.city} />
                            <Detail label="Rating" value={`${center.rating} / 5`} />
                            <Detail label="Reviews" value={String(center.reviews_count)} />
                            <div className="sm:col-span-2">
                                <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">Description</p>
                                <p className="mt-2 text-sm leading-6">{center.description ?? '-'}</p>
                            </div>
                            <div className="sm:col-span-2">
                                <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">Address</p>
                                <p className="mt-2 text-sm leading-6">{center.address ?? '-'}</p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="rounded-3xl py-5">
                        <CardHeader className="px-5"><CardTitle>Services</CardTitle></CardHeader>
                        <CardContent className="space-y-3 px-5">
                            {center.services.map((service, index) => (
                                <div key={`${service.name}-${index}`} className="rounded-2xl border border-border/70 p-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="font-medium">{service.name ?? '-'}</p>
                                        <AdminStatusBadge value={service.is_active ? 'approved' : 'pending'} />
                                    </div>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {service.price ? `${service.price} DZD` : 'No price'}
                                        {' · '}
                                        {service.duration_minutes ? `${service.duration_minutes} min` : 'No duration'}
                                    </p>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Patients who visited this center</CardTitle></CardHeader>
                    <CardContent className="px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Patient</TableHead>
                                    <TableHead>Email</TableHead>
                                    <TableHead>Last visit</TableHead>
                                    <TableHead>Visits</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {patients.map((patient) => (
                                    <TableRow key={patient.id}>
                                        <TableCell className="font-medium">{patient.full_name}</TableCell>
                                        <TableCell>{patient.email}</TableCell>
                                        <TableCell>{patient.last_visit}</TableCell>
                                        <TableCell>{patient.visits_count}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">{label}</p>
            <p className="mt-2 text-sm">{value ?? '-'}</p>
        </div>
    );
}
