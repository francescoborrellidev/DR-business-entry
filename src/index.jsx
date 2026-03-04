import { createRoot } from '@wordpress/element';
import App from './App';
import './styles/index.css';

const container = document.getElementById('dr-be-react-admin');
if (container) {
    const root = createRoot(container);
    root.render(<App />);
}
