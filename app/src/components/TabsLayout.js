import { Redirect } from 'expo-router';
import { Tabs } from 'expo-router/js-tabs';
import { Text } from 'react-native';
import { useAuth } from '../lib/auth';
import { C } from '../lib/theme';

/** tabs: [{ name, title, icon }] ; app: which user.app may see these tabs */
export default function TabsLayout({ tabs, app }) {
  const { user, ready } = useAuth();
  if (ready && !user) return <Redirect href="/login" />;
  if (ready && user && app !== 'any' && user.app !== app && !(app === 'team' && user.app === 'owner')) return <Redirect href="/" />;
  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: C.gold,
        tabBarInactiveTintColor: '#8d877b',
        tabBarStyle: { backgroundColor: '#fff', borderTopColor: C.line, height: 62, paddingBottom: 8, paddingTop: 6 },
        tabBarLabelStyle: { fontSize: 11, fontWeight: '600' },
      }}
    >
      {tabs.map((t) => (
        <Tabs.Screen
          key={t.name}
          name={t.name}
          options={{ title: t.title, tabBarIcon: ({ focused }) => <Text style={{ fontSize: 19, opacity: focused ? 1 : 0.6 }}>{t.icon}</Text> }}
        />
      ))}
    </Tabs>
  );
}
