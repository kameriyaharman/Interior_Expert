import { Redirect } from 'expo-router';
import { Loading } from '../components/ui';
import { useAuth } from '../lib/auth';

export default function Index() {
  const { user, ready } = useAuth();
  if (!ready) return <Loading />;
  if (!user) return <Redirect href="/login" />;
  if (user.app === 'owner') return <Redirect href="/(owner)/dashboard" />;
  if (user.app === 'team') return <Redirect href="/(team)/today" />;
  return <Redirect href="/(customer)/home" />;
}
