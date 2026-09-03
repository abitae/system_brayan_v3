import { Head } from '@inertiajs/react';
import { PlayCircle } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { tutoriales } from '@/routes';

type Video = {
    id: string;
    title: string;
    description: string;
    duration: string;
    thumbnail: string | null;
    videoUrl: string;
};

type Props = {
    videos: Video[];
};

export default function TutorialesIndex({ videos }: Props) {
    const [selected, setSelected] = useState<Video | null>(null);

    return (
        <>
            <Head title="Tutoriales" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Tutoriales"
                    description="Videos guía para el uso del sistema."
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {videos.map((video) => (
                        <Card
                            key={video.id}
                            className="cursor-pointer overflow-hidden transition hover:shadow-md"
                            onClick={() => setSelected(video)}
                        >
                            <div className="bg-muted flex aspect-video items-center justify-center">
                                <PlayCircle className="text-muted-foreground size-12" />
                            </div>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {video.title}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1">
                                <p className="text-muted-foreground text-sm">
                                    {video.description}
                                </p>
                                <p className="text-muted-foreground text-xs">
                                    {video.duration}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                    {videos.length === 0 && (
                        <p className="text-muted-foreground col-span-full text-center text-sm">
                            No hay tutoriales disponibles por el momento.
                        </p>
                    )}
                </div>
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{selected?.title}</DialogTitle>
                    </DialogHeader>
                    {selected && (
                        // eslint-disable-next-line jsx-a11y/media-has-caption
                        <video
                            key={selected.id}
                            src={selected.videoUrl}
                            controls
                            autoPlay
                            className="w-full rounded-md"
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

TutorialesIndex.layout = {
    breadcrumbs: [{ title: 'Tutoriales', href: tutoriales() }],
};
