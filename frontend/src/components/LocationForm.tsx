import { useEffect, useState } from 'react';
import useLocationForm from '../hooks/useLocationForm';
import { MarkerType } from '../Types';
import { REST_ENDPOINT } from '../constants';
import createHeaders from '../utils/createHeaders';
import parseJsonArray from '../utils/parseJsonArray';

interface LocationFormProps {
  content?: string;
  initialLocation?: {
    title: string;
    coord: string;
  };
}

interface ApiLocation {
  id: number;
  title: string;
  lat: number | string;
  lon: number | string;
  tag?: string | null;
}

const LocationForm = ({ content = "", initialLocation }: LocationFormProps) => {
  const {
    locationsContent,
    newTitle,
    newCoords,
    populateLocations,
    locations,
    createNewLocation,
    updateInputFromLocations,
    getCoordinatesByBrowser,
    isValid,
    handleContentChange,
    removeLocation,
    updateLocation,
  } = useLocationForm();

  const [apiLocations, setApiLocations] = useState<ApiLocation[]>([]);
  const [isLoadingLocations, setIsLoadingLocations] = useState(false);

  const loadLocations = async () => {
    setIsLoadingLocations(true);
    try {
      const response = await fetch(`${REST_ENDPOINT}/api/locations/`, {
        headers: createHeaders(),
      });
      const data = await response.json();
      setApiLocations(data.locations || []);
    } catch (e) {
      console.error('Error loading locations:', e);
    } finally {
      setIsLoadingLocations(false);
    }
  };

  const addApiLocation = (location: ApiLocation) => {
    const textarea = locationsContent.current;
    if (!textarea) return;

    const existing = parseJsonArray(textarea.value) as MarkerType[];
    const marker: MarkerType = {
      title: location.title,
      lat: Number(location.lat),
      lng: Number(location.lon),
    };
    textarea.value = JSON.stringify([...existing, marker]);
    populateLocations();
  };

  const clearNewLocationInputs = () => {
    if (newTitle.current) newTitle.current.value = '';
    if (newCoords.current) newCoords.current.value = '';
  };

  useEffect(() => {
    if (!content && !initialLocation) return;

    try {
      let locations = [];
      if (content) {
        const cleanContent = content.startsWith('"')
          ? content.slice(1, -1).replace(/\\"/g, '"').replace(/\\n/g, '')
          : content;
        locations = JSON.parse(cleanContent);
      }

      if (initialLocation) {
        const [lat, lng] = initialLocation.coord.split(',').map(coord => parseFloat(coord.trim()));
        locations.push({
          title: initialLocation.title,
          lat,
          lng
        });
      }

      if (locationsContent.current) {
        locationsContent.current.value = JSON.stringify(locations);
        populateLocations();
      }
    } catch (e) {
      console.error('Invalid JSON content or coordinates:', e);
    }
  }, [content, initialLocation]);

  const LocationItem = ({ location }: { location: MarkerType }) => (
    <div className="input-group" style={{
      display: 'flex',
      flexDirection: 'row',
      width: '100%',
      gap: '0.5rem'
    }}>
      <input
        type="text"
        className="form-control"
        value={location.title}
        onChange={(e) => updateLocation(location, 'title', e.target.value)}
      />
      <input
        type="text"
        className="form-control"
        value={`${location.lat}, ${location.lng}`}
        onChange={(e) => updateLocation(location, 'coordinates', e.target.value)}
      />
      <button
        type="button"
        className="btn btn-danger"
        onClick={() => removeLocation(location)}
      >
        <i className="fa fa-trash" />
      </button>
    </div>
  );

  return (
    <div className="location-form">
      <textarea
        ref={locationsContent}
        name="locationContent"
        className="form-control"
        placeholder="locations"
        rows={2}
        defaultValue={content}
        onChange={handleContentChange}
      />

      <button
        type="button"
        className="btn btn-secondary"
        onClick={populateLocations}
        disabled={!isValid}
        style={{ display: isValid ? 'none' : 'block' }}
      >
        Input to locations
      </button>

      <button
        type="button"
        id="locToInputBtn"
        className="btn btn-secondary"
        style={{ display: 'none' }}
        onClick={updateInputFromLocations}
      >
        Locations to input
      </button>

      <div className="locations-list mb-1">
        {locations.map((location) => (
          <LocationItem
            key={`${location.lat},${location.lng}`}
            location={location}
          />
        ))}
      </div>

      <div className="input-group">
        <input
          type="text"
          name="newLocationTitle"
          ref={newTitle}
          className="form-control"
          placeholder="Title"
        />
        <input
          type="text"
          name="newLocationCoords"
          ref={newCoords}
          className="form-control"
          placeholder="URL or lat, lon"
        />
      </div>

      <div className="d-flex justify-content-between location-action-btns">
        <button
          type="button"
          className="btn btn-success"
          onClick={createNewLocation}
        >
          Parse
        </button>
        <button
          type="button"
          className="btn btn-warning"
          onClick={clearNewLocationInputs}
        >
          Clear
        </button>
        <button
          type="button"
          className="btn btn-primary"
          onClick={getCoordinatesByBrowser}
        >
          Use Current Location
        </button>
      </div>
      <p style={{fontSize: 'small'}}>
        Coordinate grab instructions - In google maps
- Press and hold location to get coordinates
- Press and hold Home bar (bottom of screen) to get to Screen capture
- Circle the coordinates text
- Select Text, Copy
      </p>
       <button
        type="button"
        className="btn btn-secondary"
        onClick={apiLocations.length > 0 ? () => setApiLocations([]) : loadLocations}
        disabled={isLoadingLocations}
      >
        {isLoadingLocations
          ? 'Loading...'
          : apiLocations.length > 0
            ? 'Close results'
            : 'Load Saved Locations'}
      </button>

      {apiLocations.length > 0 && (
        <div className="locations-list mb-1">
          {apiLocations.map((location) => (
            <div
              key={location.id}
              className="input-group"
              style={{
                display: 'flex',
                flexDirection: 'row',
                width: '100%',
                gap: '0.5rem'
              }}
            >
              <input
                type="text"
                className="form-control"
                value={location.title}
                readOnly
              />
              <input
                type="text"
                className="form-control"
                value={`${location.lat}, ${location.lon}`}
                readOnly
              />
              <button
                type="button"
                className="btn btn-primary"
                onClick={() => addApiLocation(location)}
              >
                Add
              </button>
            </div>
          ))}
        </div>
      )}
    </div>
  );
};

export default LocationForm;
