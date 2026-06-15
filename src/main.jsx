import React, { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { Toaster } from 'react-hot-toast';
import App from './App.jsx';
import { AuthProvider } from './context/AuthContext.jsx';
import './index.css';

createRoot(document.getElementById('app')).render(
    <StrictMode>
        <BrowserRouter>
            <AuthProvider>
                <App />
                <Toaster
                    position="bottom-right"
                    toastOptions={{
                        duration: 3000,
                        style: {
                            background: '#16161F',
                            color: '#F0EEE8',
                            border: '0.5px solid rgba(255,255,255,0.1)',
                        },
                        success: {
                            style: {
                                background: '#16161F',
                                color: '#F0EEE8',
                                border: '0.5px solid rgba(245,166,35,0.35)',
                            },
                            iconTheme: { primary: '#F5A623', secondary: '#0A0A0F' },
                        },
                        error: {
                            style: {
                                background: '#16161F',
                                color: '#F0EEE8',
                                border: '0.5px solid rgba(239,68,68,0.35)',
                            },
                            iconTheme: { primary: '#EF4444', secondary: '#0A0A0F' },
                        },
                    }}
                />
            </AuthProvider>
        </BrowserRouter>
    </StrictMode>,
);


