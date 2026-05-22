import { useState, useCallback, useEffect, useRef } from 'react';
import { Excalidraw, MainMenu, WelcomeScreen } from '@excalidraw/excalidraw';
import type { ExcalidrawImperativeAPI } from '@excalidraw/excalidraw/types';
import { exportToBlob } from '@excalidraw/utils';
import { apiFetch } from './api';
import './excalidraw-app.css';

type Props = {
    initialDrawing: {
        id?: number;
        title?: string;
        data?: Record<string, unknown>;
    } | null;
    drawingId: string | null;
};

type SaveStatus = 'idle' | 'saving' | 'saved' | 'error';

export default function ExcalidrawEditor({ initialDrawing, drawingId }: Props) {
    const [saveStatus, setSaveStatus] = useState<SaveStatus>('idle');
    const [title, setTitle] = useState(initialDrawing?.title || 'Untitled Drawing');
    const [currentDrawingId, setCurrentDrawingId] = useState<number | null>(
        initialDrawing?.id ? Number(initialDrawing.id) : null
    );
    const excalidrawAPI = useRef<ExcalidrawImperativeAPI | null>(null);
    const saveTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const lastSavedDataRef = useRef<string>('');

    const saveDrawing = useCallback(async (force = false) => {
        if (!excalidrawAPI.current) return;

        const elements = excalidrawAPI.current.getSceneElements();
        const appState = excalidrawAPI.current.getAppState();

        const data = {
            type: 'excalidraw',
            version: 2,
            source: 'soul-app',
            elements,
            appState: {
                viewBackgroundColor: appState.viewBackgroundColor,
                gridSize: appState.gridSize,
            },
        };

        const serialized = JSON.stringify(data);
        if (!force && serialized === lastSavedDataRef.current) return;
        lastSavedDataRef.current = serialized;

        setSaveStatus('saving');

        try {
            let thumbnail: string | null = null;
            try {
                const blob = await exportToBlob({
                    elements: elements as any,
                    appState: {
                        ...appState,
                        exportBackground: true,
                        exportWithDarkMode: false,
                    },
                    files: (excalidrawAPI.current as any).getFiles?.() || null,
                    opts: {
                        mimeType: 'image/png',
                        quality: 0.7,
                        maxWidthOrHeight: 400,
                    },
                });
                if (blob) {
                    thumbnail = await new Promise<string>((resolve) => {
                        const reader = new FileReader();
                        reader.onloadend = () => resolve(reader.result as string);
                        reader.readAsDataURL(blob);
                    });
                }
            } catch {
                // thumbnail generation is optional
            }

            const payload: Record<string, unknown> = {
                title,
                data,
                ...(thumbnail ? { thumbnail } : {}),
            };

            if (currentDrawingId) {
                const res = await apiFetch(`/api/drawings/${currentDrawingId}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });
                if (!res.ok) throw new Error('Save failed');
            } else {
                const res = await apiFetch('/api/drawings', {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });
                if (!res.ok) throw new Error('Save failed');
                const created = await res.json();
                setCurrentDrawingId(created.id);
                window.history.replaceState(null, '', `/excalidraw/${created.id}`);
            }

            setSaveStatus('saved');
            setTimeout(() => setSaveStatus('idle'), 2000);
        } catch {
            setSaveStatus('error');
            setTimeout(() => setSaveStatus('idle'), 3000);
        }
    }, [title, currentDrawingId]);

    const debouncedSave = useCallback(() => {
        if (saveTimerRef.current) clearTimeout(saveTimerRef.current);
        saveTimerRef.current = setTimeout(() => saveDrawing(), 3000);
    }, [saveDrawing]);

    const handleChange = useCallback(() => {
        debouncedSave();
    }, [debouncedSave]);

    useEffect(() => {
        const handleKeyDown = (e: KeyboardEvent) => {
            if ((e.metaKey || e.ctrlKey) && e.key === 's') {
                e.preventDefault();
                saveDrawing(true);
            }
        };
        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [saveDrawing]);

    useEffect(() => {
        return () => {
            if (saveTimerRef.current) clearTimeout(saveTimerRef.current);
        };
    }, []);

    return (
        <div className="excalidraw-wrapper">
            <div className="excalidraw-topbar">
                <a href="/excalidraw" className="excalidraw-back-btn">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M19 12H5M12 19l-7-7 7-7" />
                    </svg>
                    Drawings
                </a>
                <input
                    type="text"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    onBlur={() => saveDrawing(true)}
                    onKeyDown={(e) => { if (e.key === 'Enter') { e.currentTarget.blur(); } }}
                    className="excalidraw-title-input"
                    placeholder="Drawing title..."
                />
                <div className="excalidraw-save-status">
                    {saveStatus === 'saving' && <span className="save-saving">Saving...</span>}
                    {saveStatus === 'saved' && <span className="save-saved">✓ Saved</span>}
                    {saveStatus === 'error' && <span className="save-error">✗ Error saving</span>}
                </div>
            </div>
            <div className="excalidraw-container">
                <Excalidraw
                    ref={(api) => { excalidrawAPI.current = api; }}
                    initialData={
                        initialDrawing?.data
                            ? {
                                  elements: (initialDrawing.data as any).elements || [],
                                  appState: (initialDrawing.data as any).appState || {},
                                  scrollToContent: true,
                              }
                            : undefined
                    }
                    onChange={handleChange}
                    gridModeEnabled={false}
                    viewModeEnabled={false}
                    theme={document.documentElement.classList.contains('dark') ? 'dark' : 'light'}
                >
                    <MainMenu>
                        <MainMenu.DefaultItems.LoadScene />
                        <MainMenu.DefaultItems.SaveToActiveFile />
                        <MainMenu.DefaultItems.Export />
                        <MainMenu.DefaultItems.ClearCanvas />
                        <MainMenu.DefaultItems.ToggleTheme />
                        <MainMenu.DefaultItems.ChangeCanvasBackground />
                    </MainMenu>
                    <WelcomeScreen>
                        <WelcomeScreen.Hints.ToolbarHint />
                        <WelcomeScreen.Hints.MenuHint />
                        <WelcomeScreen.Hints.HelpHint />
                    </WelcomeScreen>
                </Excalidraw>
            </div>
        </div>
    );
}
