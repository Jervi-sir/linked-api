import { Head } from '@inertiajs/react';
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

type Props = {
    patient: {
        id: number;
        full_name: string | null;
        email: string | null;
        phone: string | null;
        city: string | null;
        gender: string | null;
        date_of_birth: string | null;
        address: string | null;
        medical_notes: string | null;
    };
    visits: Array<{
        id: number;
        reference: string;
        destination_type: string;
        status: string;
        visit_type: string | null;
        service_name: string | null;
        booking_date: string | null;
        booking_time: string | null;
    }>;
    stats: Record<string, number>;
};

export default function PatientShow({ patient, visits, stats }: Props) {
    return (
        <>
            <Head title={patient.full_name ?? 'Patient'} />

            <div className="space-y-8">
                <div className="space-y-2">
                    <p className="text-sm uppercase tracking-[0.22em] text-muted-foreground">Patient profile</p>
                    <h1 className="text-3xl font-semibold tracking-tight">{patient.full_name}</h1>
                </div>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard label="Total bookings" value={stats.total_bookings} />
                    <AdminStatCard label="Completed bookings" value={stats.completed_bookings} />
                    <AdminStatCard label="Doctor visits" value={stats.doctor_visits} />
                    <AdminStatCard label="Center visits" value={stats.center_visits} />
                </div>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Patient details</CardTitle></CardHeader>
                    <CardContent className="grid gap-4 px-5 sm:grid-cols-2">
                        <Detail label="Email" value={patient.email} />
                        <Detail label="Phone" value={patient.phone} />
                        <Detail label="City" value={patient.city} />
                        <Detail label="Gender" value={patient.gender} />
                        <Detail label="Date of birth" value={patient.date_of_birth} />
                        <Detail label="Address" value={patient.address} />
                        <div className="sm:col-span-2">
                            <p className="text-xs uppercase tracking-[0.22em] text-muted-foreground">Medical notes</p>
                            <p className="mt-2 text-sm leading-6">{patient.medical_notes ?? '-'}</p>
                        </div>
                    </CardContent>
                </Card>

                <Card className="rounded-3xl py-5">
                    <CardHeader className="px-5"><CardTitle>Where this patient went</CardTitle></CardHeader>
                    <CardContent className="px-5">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Reference</TableHead>
                                    <TableHead>Destination</TableHead>
                                    <TableHead>Type</TableHead>
                                    <TableHead>Service</TableHead>
                                    <TableHead>Date</TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {visits.map((visit) => (
                                    <TableRow key={visit.id}>
                                        <TableCell className="font-medium">{visit.reference}</TableCell>
                                        <TableCell>{visit.destination_type}</TableCell>
                                        <TableCell>{visit.visit_type ?? '-'}</TableCell>
                                        <TableCell>{visit.service_name ?? '-'}</TableCell>
                                        <TableCell>{visit.booking_date} {visit.booking_time}</TableCell>
                                        <TableCell><AdminStatusBadge value={visit.status} /></TableCell>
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
            <p className="mt-2 text-sm capitalize">{value ?? '-'}</p>
        </div>
    );
}
