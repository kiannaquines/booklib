import { BookOpen, Wrench } from 'lucide-react';
import { useState } from 'react';

export function InventoryThumbnail({ image, title, kind }: { image: string | null; title: string; kind: 'book' | 'equipment' }) {
    const [failedImage, setFailedImage] = useState<string | null>(null);
    const Icon = kind === 'book' ? BookOpen : Wrench;

    return (
        <div className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted">
            {image && failedImage !== image ? (
                <img src={image} alt={title} className="h-full w-full object-cover" loading="lazy" onError={() => setFailedImage(image)} />
            ) : (
                <Icon aria-hidden="true" className="h-5 w-5 text-muted-foreground" />
            )}
        </div>
    );
}
