import React from 'react';
import { useState } from 'react';
import { apiFetch } from './api';

type Drawing = {
    id: number;
    title: string;
    thumbnail: string | null;
    created_at: string;
    updated_at: string;
};

type Props = {
    drawings: Drawing[];
};

export default function DrawingList({ drawings: initialDrawings }: Props) {
    const [drawings, setDrawings] = useState(initialDrawings);
    const [deleteConfirmId, setDeleteConfirmId] = useState<number | null>(null);
    const [search, setSearch] = useState('');

    const filtered = drawings.filter((d) =>
        d.title.toLowerCase().includes(search.toLowerCase())
    );

    const handleDelete = async (id: number) => {
        try {
            const res = await apiFetch(`/api/drawings/${id}`, {
                method: 'DELETE',
            });
            if (!res.ok) throw new Error();
            setDrawings((prev) => prev.filter((d) => d.id !== id));
            setDeleteConfirmId(null);
        } catch {
            alert('Failed to delete drawing');
        }
    };

    const formatDate = (dateStr: string) => {
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    return (
        <div className="excalidraw-list-page">
            <div className="excalidraw-list-header">
                <div className="excalidraw-list-header-inner">
                    <div className="excalidraw-list-title-row">
                        <h1 className="excalidraw-list-title">Excalidraw</h1>
                        <a href="/dashboard" className="excalidraw-back-dashboard">
                            ← Dashboard
                        </a>
                    </div>
                    <div className="excalidraw-list-actions">
                        <input
                            type="text"
                            placeholder="Search drawings..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="excalidraw-search-input"
                        />
                        <a href="/excalidraw/new" className="excalidraw-new-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <path d="M12 5v14M5 12h14" />
                            </svg>
                            New Drawing
                        </a>
                    </div>
                </div>
            </div>

            <div className="excalidraw-list-content">
                {filtered.length === 0 ? (
                    <div className="excalidraw-empty">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" opacity="0.4">
                            <path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                        </svg>
                        <p>{search ? 'No drawings match your search' : 'No drawings yet'}</p>
                        {!search && (
                            <a href="/excalidraw/new" className="excalidraw-new-btn">
                                Create your first drawing
                            </a>
                        )}
                    </div>
                ) : (
                    <div className="excalidraw-grid">
                        {filtered.map((drawing) => (
                            <div key={drawing.id} className="excalidraw-card">
                                <a href={`/excalidraw/${drawing.id}`} className="excalidraw-card-link">
                                    <div className="excalidraw-card-thumb">
                                        {drawing.thumbnail ? (
                                            <img src={drawing.thumbnail} alt={drawing.title} />
                                        ) : (
                                            <div className="excalidraw-card-placeholder">
                                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                                                    <path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                                                </svg>
                                            </div>
                                        )}
                                    </div>
                                    <div className="excalidraw-card-info">
                                        <h3 className="excalidraw-card-title">{drawing.title}</h3>
                                        <p className="excalidraw-card-date">
                                            {formatDate(drawing.updated_at)}
                                        </p>
                                    </div>
                                </a>
                                <button
                                    className="excalidraw-card-delete"
                                    onClick={(e) => {
                                        e.preventDefault();
                                        setDeleteConfirmId(drawing.id);
                                    }}
                                    title="Delete drawing"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                        <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2" />
                                    </svg>
                                </button>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {deleteConfirmId && (
                <div className="excalidraw-modal-overlay" onClick={() => setDeleteConfirmId(null)}>
                    <div className="excalidraw-modal" onClick={(e) => e.stopPropagation()}>
                        <h3>Delete Drawing</h3>
                        <p>Are you sure you want to delete this drawing? This cannot be undone.</p>
                        <div className="excalidraw-modal-actions">
                            <button
                                className="excalidraw-btn-secondary"
                                onClick={() => setDeleteConfirmId(null)}
                            >
                                Cancel
                            </button>
                            <button
                                className="excalidraw-btn-danger"
                                onClick={() => handleDelete(deleteConfirmId)}
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
