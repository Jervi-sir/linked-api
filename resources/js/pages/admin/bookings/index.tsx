import { Head, router, useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import { AdminStatusBadge } from '@/components/admin/admin-status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';
import { index as bookingsIndex } from '@/routes/admin/bookings';

type BookingRow = {
    id: number;
    reference: string;
    patient_name: string | null;
    patient_email: string | null;
    bookable_type: string;
    service_name: string | null;
    booking_date: string | null;
    booking_time: string | null;
    visit_type: string | null;
    status: string;
};

type Props = {
    bookings: Paginated<BookingRow>;
    filters: { search: string; status: string; bookable_type: string; date: string };
    stats: Record<string, number>;
};

export default function BookingsIndex({ bookings, filters, stats }: Props) {
    const form = useForm({
        search: filters.search ?? '',
        status: filters.status ?? 'all',
        bookable_type: filters.bookable_type ?? 'all',
        date: filters.date ?? '',
    });

    function submit() {
        router.get(
            bookingsIndex().url,
            {
                search: form.data.search || undefined,
                status: form.data.status === 'all' ? undefined : form.data.status,
                bookable_type: form.data.bookable_type === 'all' ? undefined : form.data.bookable_type,
                date: form.data.date || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Bookings" />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Admin / Bookings</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Bookings</h1>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total bookings" value={stats.total} />
                    <AdminStatCard label="Pending" value={stats.pending} />
                    <AdminStatCard label="Confirmed" value={stats.confirmed} />
                    <AdminStatCard label="Completed" value={stats.completed} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Filters</CardTitle></CardHeader>
                    <CardContent className="grid gap-3 px-5 md:grid-cols-2 xl:grid-cols-5">
                        <div className="relative xl:col-span-2">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={form.data.search} onChange={(event) => form.setData('search', event.target.value)} placeholder="Search reference, patient..." className="pl-9" />
                        </div>
                        <select value={form.data.status} onChange={(event) => form.setData('status', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                            <option value="all">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <select value={form.data.bookable_type} onChange={(event) => form.setData('bookable_type', event.target.value)} className="border-input rounded-md border bg-transparent px-3 py-2.5 text-sm shadow-xs">
                            <option value="all">All destinations</option>
                            <option value="doctor">Doctor</option>
                            <option value="center">Center</option>
                        </select>
                        <Input type="date" value={form.data.date} onChange={(event) => form.setData('date', event.target.value)} />
                        <div className="flex gap-2 xl:col-span-5">
                            <Button onClick={submit}>Apply filters</Button>
                            <Button variant="outline" onClick={() => router.get(bookingsIndex().url, {}, { preserveScroll: true, preserveState: true })}>Reset</Button>
                        </div>
                    </CardContent>
                </Card>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Bookings table</CardTitle></CardHeader>
                    <CardContent className="space-y-5 px-5">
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
                                {bookings.data.map((booking) => (
                                    <TableRow key={booking.id}>
                                        <TableCell className="font-medium">{booking.reference}</TableCell>
                                        <TableCell>
                                            <div>{booking.patient_name ?? '-'}</div>
                                            <div className="text-xs text-muted-foreground">{booking.patient_email ?? '-'}</div>
                                        </TableCell>
                                        <TableCell className="capitalize">{booking.bookable_type}</TableCell>
                                        <TableCell>{booking.service_name ?? '-'}</TableCell>
                                        <TableCell>{booking.booking_date} {booking.booking_time}</TableCell>
                                        <TableCell><AdminStatusBadge value={booking.status} /></TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                        <AdminPagination links={bookings.links} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
