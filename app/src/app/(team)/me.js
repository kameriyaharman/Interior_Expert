import { router } from 'expo-router';
import { Btn, Card, H2, Muted, Screen } from '../../components/ui';
import { useAuth } from '../../lib/auth';

export default function Me() {
  const { user, logout } = useAuth();
  return (
    <Screen title={user?.name || 'Me'} sub={'+91 ' + (user?.phone || '')}>
      <Card>
        <H2>Role: {user?.role}</H2>
        <Muted>Your sites, visits and requests are assigned from the office admin panel.</Muted>
      </Card>
      {user?.app === 'owner' ? <Btn kind="dark" title="Back to owner app" onPress={() => router.replace('/(owner)/dashboard')} style={{ marginBottom: 10 }} /> : null}
      <Btn kind="red" title="Logout" onPress={async () => { await logout(); router.replace('/login'); }} />
    </Screen>
  );
}
