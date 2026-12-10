import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { registerAjax } from './ajax';
import { registerCommunity } from './community';
import { registerConfirm } from './confirm';
import { connectEcho } from './echo';
import { registerEditor } from './editor';
import { registerBrowse } from './browse';
import { registerEvents } from './events';
import { registerMotion } from './motion';
import { registerNavigate } from './navigate';
import { registerTabs } from './tabs';
import { registerToasts } from './toasts';

window.Alpine = Alpine;
window.connectEcho = connectEcho;

Alpine.plugin(focus);
registerMotion(Alpine);
registerToasts(Alpine);
registerAjax(Alpine);
registerCommunity(Alpine);
registerConfirm(Alpine);
registerTabs(Alpine);
registerBrowse(Alpine);
registerEvents(Alpine);
registerEditor(Alpine);

Alpine.start();
registerNavigate();
