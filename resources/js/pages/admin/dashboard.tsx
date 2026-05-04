import { Head, Link } from '@inertiajs/react';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes/admin';
import { index as bookingsIndex } from '@/routes/admin/bookings';

type Props = {
    stats: Record<string, number>;
    recentBookings: Array<{
        id: number;
        reference: string;
        patient_name: string | null;
        destination_type: string;
        status: string;
        booking_date: string | null;
        booking_time: string | null;
        service_name: string | null;
    }>;
};

export default function AdminDashboard({ stats, recentBookings }: Props) {
    return (
        <>
            <Head title="Admin dashboard" />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">
                        Admin overview
                    </p>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Healthcare operations dashboard
                    </h1>
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        Track approvals, booking flow, patient volume, and the
                        current state of doctors and centers from one place.
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Doctors" value={stats.doctors} hint={`${stats.pending_doctors} pending approvals`} />
                    <AdminStatCard label="Centers" value={stats.centers} hint={`${stats.pending_centers} pending approvals`} />
                    <AdminStatCard label="Patients" value={stats.patients} hint="Registered patient profiles" />
                    <AdminStatCard label="Bookings" value={stats.bookings} hint={`${stats.confirmed_bookings} confirmed / ${stats.completed_bookings} completed`} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="flex flex-row items-center justify-between px-5">
                        <div>
                            <CardTitle>Recent bookings</CardTitle>
                            <p className="text-sm text-muted-foreground">
                                Latest activity across doctors and centers.
                            </p>
                        </div>
                        <Link href={bookingsIndex()} className="text-sm font-medium text-primary">
                            Open bookings
                        </Link>
                    </CardHeader>
                    <CardContent className="px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Reference</TableHead>
                                    <TableHead>Patient</TableHead>
                                    <TableHead>Destination</TableHead>
                                    <TableHead>Service</TableHead>
                                    <TableHead>Date</TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {recentBookings.map((booking) => (
                                    <TableRow key={booking.id}>
                                        <TableCell className="font-medium">{booking.reference}</TableCell>
                                        <TableCell>{booking.patient_name ?? '-'}</TableCell>
                                        <TableCell>{booking.destination_type}</TableCell>
                                        <TableCell>{booking.service_name ?? '-'}</TableCell>
                                        <TableCell>
                                            {booking.booking_date} {booking.booking_time}
                                        </TableCell>
                                        <TableCell>
                                            <AdminStatusBadge value={booking.status} />
                                        </TableCell>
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

AdminDashboard.layout = { breadcrumbs: [{ title: 'Admin', href: dashboard() }] };
