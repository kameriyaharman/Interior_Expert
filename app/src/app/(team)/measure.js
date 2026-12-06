import { useEffect, useState } from 'react';
import { Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Field, H2, Muted, Row, Screen, notify } from '../../components/ui';
import ProjectPicker from '../../components/ProjectPicker';
import { api } from '../../lib/api';
import { takePhoto } from '../../lib/photos';
import { C } from '../../lib/theme';

/** Measurement entry in feet; area auto-calculated in sq ft. Works for a site visit or a running project. */
export default function Measure() {
  const params = useLocalSearchParams();
  const [visitId, setVisitId] = useState(params.visit_id || null);
  const [pid, setPid] = useState(null);
  const [room, setRoom] = useState('Kitchen');
  const [label, setLabel] = useState('');
  const [L, setL] = useState('');
  const [W, setW] = useState('');
  const [notes, setNotes] = useState('');
  const [photo, setPhoto] = useState(null);
  const [list, setList] = useState([]);
  const [total, setTotal] = useState(0);
  const [busy, setBusy] = useState(false);
  useEffect(() => { if (params.visit_id) setVisitId(params.visit_id); }, [params.visit_id]);

  const q = visitId ? `visit_id=${visitId}` : pid ? `project_id=${pid}` : null;
  const load = async () => { if (!q) return; try { const r = await api.get('measurements?' + q); setList(r.measurements); setTotal(r.total_sqft); } catch (e) {} };
  useEffect(() => { load(); }, [q]); // eslint-disable-line react-hooks/exhaustive-deps

  const area = (+L || 0) * (+W || 0);
  const pick = async () => {
    const ph = await takePhoto();
    if (ph) setPhoto(ph);
  };
  const save = async () => {
    setBusy(true);
    try {
      await api.upload('measurements', { visit_id: visitId || '', project_id: visitId ? '' : pid || '', room, label: label || 'Wall', length_ft: L, width_ft: W, notes }, { photo: photo ? [photo] : [] });
      setLabel(''); setL(''); setW(''); setNotes(''); setPhoto(null); load();
    } catch (e) { notify('Error', e.message); } finally { setBusy(false); }
  };
  return (
    <Screen title="Measurement" sub={visitId ? `Site visit · ${params.label || '#' + visitId}` : 'Running site'}>
      {visitId ? <Btn small kind="light" title="Switch to a running site" onPress={() => setVisitId(null)} style={{ alignSelf: 'flex-start', marginBottom: 10 }} /> : <ProjectPicker value={pid} onChange={setPid} />}
      <Card>
        <Field label="Room" value={room} onChangeText={setRoom} placeholder="Kitchen / Master bedroom" />
        <Field label="Wall / item" value={label} onChangeText={setLabel} placeholder="Wall A / Window / Ceiling" />
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <View style={{ flex: 1 }}><Field label="Length (ft)" value={L} onChangeText={setL} keyboardType="decimal-pad" /></View>
          <View style={{ flex: 1 }}><Field label="Width / height (ft)" value={W} onChangeText={setW} keyboardType="decimal-pad" /></View>
        </View>
        {area ? <Text style={{ color: C.gold, fontWeight: '800', marginBottom: 10 }}>= {area.toFixed(2)} sq ft</Text> : null}
        <Field label="Notes" value={notes} onChangeText={setNotes} placeholder="Gas pipe on wall B" />
        <View style={{ flexDirection: 'row', gap: 10 }}>
          <Btn kind="light" title={photo ? '📷 Photo added' : '📷 Photo'} onPress={pick} style={{ flex: 1 }} />
          <Btn title="Save" onPress={save} loading={busy} disabled={!q || !(L || notes)} style={{ flex: 1 }} />
        </View>
      </Card>
      <Card>
        <H2>Saved ({total.toFixed ? total.toFixed(2) : total} sq ft)</H2>
        {list.map((m) => <Row key={m.id} left={`${m.room} · ${m.label}${m.notes ? ' — ' + m.notes : ''}`} right={m.width_ft ? `${+m.length_ft} × ${+m.width_ft} = ${+m.area_sqft}` : m.length_ft ? `${+m.length_ft} ft` : ''} />)}
        {!list.length ? <Muted>Nothing saved yet</Muted> : null}
      </Card>
    </Screen>
  );
}
