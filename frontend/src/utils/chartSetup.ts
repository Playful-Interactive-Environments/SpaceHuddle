// Registers the chart.js parts used in the app. Imported by every component that
// renders a chart, so chart.js is only loaded when a chart is shown.
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  ArcElement,
  PointElement,
  Filler,
  RadialLinearScale,
} from 'chart.js';

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  ArcElement,
  PointElement,
  Filler,
  RadialLinearScale
);

ChartJS.defaults.font.family =
  "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif, 'Font Awesome'";
