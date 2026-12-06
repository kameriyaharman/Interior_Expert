import { useState } from 'react';
import { Image, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Field, Loading, Muted, Pill, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { takePhoto } from '../lib/photos';
import { useLoad } from '../lib/useLoad';
import { C } from '../lib/theme';

export default function Snags() {
  const { pid } = useLocalSearchParams();
  const { data, reload } = useLoad(`snags?project_id=${pid}`);
  const [title, setTitle] = useState('');
  const [photo, setPhoto] = useState(null);
  const [busy, setBusy] = useState(false);
  const add = async () => {
    setBusy(true);
    try { await api.upload('snags', { project_id: pid, title }, { photo: photo ? [photo] : [] }); setTitle(''); setPhoto(null); reload(); } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  const toggle = async (s) => { try { await api.post(`snags/${s.id}`, { status: s.status === 'fixed' ? 'pending' : 'fixed' }); reload(); } catch (e) { notify('Error', e.message); } };
  const pending = (data?.snags || []).filter((s) => s.status === 'pending').length;
  return (
    <Screen back title="Snag list" sub={data ? `${pending} pending` : ''}>
      <Card>
        <Field label="New snag" value={title} onChangeText={setTitle} placeholder="Cabin door alignment" />
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <Btn kind="light" title={photo ? '📷 Added' : '📷 Photo'} onPress={async () => setPhoto(await takePhoto())} style={{ flex: 1 }} />
          <Btn title="Add" onPress={add} loading={busy} disabled={!title} style={{ flex: 1 }} />
        </View>
      </Card>
      {!data ? <Loading /> : null}
      {(data?.snags || []).map((s) => (
        <Card key={s.id} onPress={() => toggle(s)} style={{ flexDirection: 'row', alignItems: 'center' }}>
          {s.photo ? <Image source={{ uri: s.photo }} style={{ width: 46, height: 46, borderRadius: 8, marginRight: 10 }} /> : null}
          <Text style={{ flex: 1, color: C.ink, fontWeight: '600', textDecorationLine: s.status === 'fixed' ? 'line-through' : 'none' }}>{s.title}</Text>
          <Pill status={s.status} />
        </Card>
      ))}
      {data?.snags?.length ? <Muted>Tap an item to mark fixed / pending</Muted> : null}
    </Screen>
  );
}
