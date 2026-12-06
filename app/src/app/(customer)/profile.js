import { useEffect, useState } from 'react';
import { Text } from 'react-native';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { Btn, Card, Field, H2, Muted, Pill, Screen, notify } from '../../components/ui';
import { api } from '../../lib/api';
import { useAuth } from '../../lib/auth';
import { useLoad } from '../../lib/useLoad';
import { C } from '../../lib/theme';

export default function Profile() {
  const { user, config, logout, refreshMe } = useAuth();
  const [name, setName] = useState(user?.name || '');
  useEffect(() => { if (user?.name) setName((n) => n || user.name); }, [user?.name]);
  const visits = useLoad('visits');
  const reqs = useLoad('service-requests');
  const save = async () => { try { await api.post('me', { name }); await refreshMe(); notify('Saved'); } catch (e) { notify('Error', e.message); } };
  return (
    <Screen title="Profile" sub={'+91 ' + (user?.phone || '')}>
      <Card>
        <Field label="Your name" value={name} onChangeText={setName} />
        <Btn kind="dark" title="Save" onPress={save} />
      </Card>
      <Card>
        <H2>My site visits</H2>
        {(visits.data?.visits || []).map((v) => <Text key={v.id} style={{ color: C.ink, marginBottom: 6 }}>{v.date_label} · {v.visit_time} — {v.address}  <Pill status={v.status} /></Text>)}
        {!visits.data?.visits?.length ? <Muted>No visits booked yet</Muted> : null}
        <Btn kind="light" title="Book a site visit" onPress={() => router.push('/book-visit')} style={{ marginTop: 8 }} />
      </Card>
      <Card>
        <H2>My service requests</H2>
        {(reqs.data?.requests || []).map((r) => <Text key={r.id} style={{ color: C.ink, marginBottom: 6 }}>{r.issue}  <Pill status={r.status} /></Text>)}
        {!reqs.data?.requests?.length ? <Muted>None</Muted> : null}
        <Btn kind="light" title="Warranty, service & referral" onPress={() => router.push('/warranty')} style={{ marginTop: 8 }} />
      </Card>
      <Card>
        <H2>{config?.company_name}</H2>
        <Muted>{config?.tagline} · {config?.city}</Muted>
        {config?.phone ? <Btn kind="light" title={'📞 Call ' + config.phone} onPress={() => Linking.openURL('tel:' + config.phone)} style={{ marginTop: 8 }} /> : null}
        {config?.whatsapp ? <Btn kind="light" title="💬 WhatsApp us" onPress={() => Linking.openURL('https://wa.me/91' + config.whatsapp)} style={{ marginTop: 8 }} /> : null}
      </Card>
      <Btn kind="red" title="Logout" onPress={async () => { await logout(); router.replace('/login'); }} />
    </Screen>
  );
}
